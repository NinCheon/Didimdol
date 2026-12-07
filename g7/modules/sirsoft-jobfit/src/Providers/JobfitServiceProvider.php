<?php

namespace Modules\Sirsoft\Jobfit\Providers;

use App\Extension\BaseModuleServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Modules\Sirsoft\Jobfit\Console\Commands\AnalyzeTrendsCommand;
use Modules\Sirsoft\Jobfit\Console\Commands\CollectInternshipsCommand;
use Modules\Sirsoft\Jobfit\Console\Commands\ReadInternshipContentsCommand;
use Modules\Sirsoft\Jobfit\Console\Commands\SummarizeInternshipsCommand;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitInternshipRepositoryInterface;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitMentoringRepositoryInterface;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitPortfolioRepositoryInterface;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitProfileRepositoryInterface;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitTrendReportRepositoryInterface;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\MemberRoleRepositoryInterface;
use Modules\Sirsoft\Jobfit\Repositories\JobfitInternshipRepository;
use Modules\Sirsoft\Jobfit\Repositories\JobfitMentoringRepository;
use Modules\Sirsoft\Jobfit\Repositories\JobfitPortfolioRepository;
use Modules\Sirsoft\Jobfit\Repositories\JobfitProfileRepository;
use Modules\Sirsoft\Jobfit\Repositories\JobfitTrendReportRepository;
use Modules\Sirsoft\Jobfit\Repositories\MemberRoleRepository;
use Modules\Sirsoft\Jobfit\Services\Internship\Summary\AnthropicInternshipSummarizer;
use Modules\Sirsoft\Jobfit\Services\Internship\Summary\InternshipSummarizerInterface;
use Modules\Sirsoft\Jobfit\Services\LearningService;
use Modules\Sirsoft\Jobfit\Services\Mentoring\BoardMentoringPostLookup;
use Modules\Sirsoft\Jobfit\Services\Mentoring\MentoringPostLookupInterface;
use Modules\Sirsoft\Jobfit\Services\MentoringService;
use Modules\Sirsoft\Jobfit\Services\Portfolio\AnthropicPortfolioAnalyzer;
use Modules\Sirsoft\Jobfit\Services\Portfolio\PortfolioAnalyzerInterface;
use Modules\Sirsoft\Jobfit\Services\Trend\AnthropicTrendAdvisor;
use Modules\Sirsoft\Jobfit\Services\Trend\TrendAdvisorInterface;

class JobfitServiceProvider extends BaseModuleServiceProvider
{
    protected string $moduleIdentifier = 'sirsoft-jobfit';

    protected array $repositories = [
        JobfitProfileRepositoryInterface::class => JobfitProfileRepository::class,
        JobfitInternshipRepositoryInterface::class => JobfitInternshipRepository::class,
        MemberRoleRepositoryInterface::class => MemberRoleRepository::class,
        JobfitPortfolioRepositoryInterface::class => JobfitPortfolioRepository::class,
        JobfitMentoringRepositoryInterface::class => JobfitMentoringRepository::class,
        JobfitTrendReportRepositoryInterface::class => JobfitTrendReportRepository::class,
    ];

    /** 모듈 캐시 드라이버(CacheInterface)를 주입받는 서비스 */
    protected array $cacheServices = [
        MentoringService::class,
        LearningService::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->bind(
            PortfolioAnalyzerInterface::class,
            AnthropicPortfolioAnalyzer::class,
        );
        $this->app->bind(
            InternshipSummarizerInterface::class,
            AnthropicInternshipSummarizer::class,
        );
        $this->app->bind(
            MentoringPostLookupInterface::class,
            BoardMentoringPostLookup::class,
        );
        $this->app->bind(
            TrendAdvisorInterface::class,
            AnthropicTrendAdvisor::class,
        );
    }

    public function boot(): void
    {
        parent::boot();

        // 이름 붙인 제한기 — 이름 없는 throttle:N,M 은 IP 당 카운터 하나를 다른 라우트와 나눠 써서
        // 한쪽이 다른 쪽 한도를 소진시킨다. 가입 여부 조회는 대량 대입을 막도록 분당 10회.
        RateLimiter::for('sirsoft-jobfit.email-availability', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        // 포트폴리오 AI 정리는 건마다 비용이 든다 — 회원당 시간 5회·하루 10회
        RateLimiter::for('sirsoft-jobfit.portfolio-analyze', fn (Request $request) => [
            Limit::perHour(5)->by('h:'.($request->user()?->id ?? $request->ip())),
            Limit::perDay(10)->by('d:'.($request->user()?->id ?? $request->ip())),
        ]);

        // 멘토링 미팅룸 — 위치 신호는 2초마다(회원당 분당 90회), 메시지는 분당 30회, 일정 제안은 시간 20회
        RateLimiter::for('sirsoft-jobfit.mentoring-sync', fn (Request $request) => Limit::perMinute(90)->by('u:'.($request->user()?->id ?? $request->ip())));
        RateLimiter::for('sirsoft-jobfit.mentoring-message', fn (Request $request) => Limit::perMinute(30)->by('u:'.($request->user()?->id ?? $request->ip())));
        // 맞춤 학습 추천 — 하루 한 번만 AI 를 부르고 나머지는 캐시지만, 캐시가 빈 회원이 몰려도 비용이 묶이게 회원당 시간 30회
        RateLimiter::for('sirsoft-jobfit.learning', fn (Request $request) => Limit::perHour(30)->by('u:'.($request->user()?->id ?? $request->ip())));
        RateLimiter::for('sirsoft-jobfit.mentoring-propose', fn (Request $request) => Limit::perHour(20)->by('u:'.($request->user()?->id ?? $request->ip())));

        if ($this->app->runningInConsole()) {
            $this->commands([
                AnalyzeTrendsCommand::class,
                CollectInternshipsCommand::class,
                ReadInternshipContentsCommand::class,
                SummarizeInternshipsCommand::class,
            ]);
        }
    }
}
