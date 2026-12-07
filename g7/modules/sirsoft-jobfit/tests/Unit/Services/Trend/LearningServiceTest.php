<?php

namespace Modules\Sirsoft\Jobfit\Tests\Unit\Services\Trend;

use App\Contracts\Extension\CacheInterface;
use Carbon\CarbonImmutable;
use Mockery;
use Modules\Sirsoft\Jobfit\Models\JobfitPortfolio;
use Modules\Sirsoft\Jobfit\Models\JobfitTrendReport;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitPortfolioRepositoryInterface;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitProfileRepositoryInterface;
use Modules\Sirsoft\Jobfit\Services\LearningService;
use Modules\Sirsoft\Jobfit\Services\Trend\TrendAdvisorException;
use Modules\Sirsoft\Jobfit\Services\Trend\TrendAdvisorInterface;
use Modules\Sirsoft\Jobfit\Services\TrendService;
use Modules\Sirsoft\Jobfit\Tests\ModuleTestCase;

/**
 * 학습 추천 — 포트폴리오(객관적 자료)가 있으면 맞춤, 없으면 그날 트렌드의 공통 추천
 */
class LearningServiceTest extends ModuleTestCase
{
    /** @var array<string, mixed> */
    private array $store = [];

    private function trend(): JobfitTrendReport
    {
        $t = new JobfitTrendReport;
        $t->forceFill(['report_date' => '2026-12-07', 'status' => 'ready', 'stats' => ['top_fields' => ['ai']],
            'analysis' => ['hot_skills' => ['Python'], 'insights' => [['title' => 'AI 증가', 'detail' => '']], 'learning' => [['type' => 'course', 'title' => '공통 강의', 'provider' => 'coursera', 'url' => 'https://www.coursera.org/search?query=x']]]]);

        return $t;
    }

    private function service(?JobfitPortfolio $portfolio, TrendAdvisorInterface $advisor): LearningService
    {
        $portfolios = Mockery::mock(JobfitPortfolioRepositoryInterface::class);
        $portfolios->shouldReceive('findByUserId')->andReturn($portfolio);
        $profiles = Mockery::mock(JobfitProfileRepositoryInterface::class);
        $profiles->shouldReceive('findByUserId')->andReturn(null);
        $trends = Mockery::mock(TrendService::class);
        $trends->shouldReceive('latest')->andReturn($this->trend());
        $store = &$this->store;
        $cache = Mockery::mock(CacheInterface::class);
        $cache->shouldReceive('get')->andReturnUsing(function ($k, $d = null) use (&$store) {
            return $store[$k] ?? $d;
        });
        $cache->shouldReceive('put')->andReturnUsing(function ($k, $v) use (&$store) {
            $store[$k] = $v;

            return true;
        });

        return new LearningService($portfolios, $profiles, $trends, $advisor, $cache);
    }

    private function portfolio(): JobfitPortfolio
    {
        $p = new JobfitPortfolio;
        $p->forceFill(['user_id' => 3, 'analyzed_at' => CarbonImmutable::parse('2026-12-01 10:00'), 'summary' => [
            'headline' => '데이터를 다루는 학생', 'fields' => ['ai'], 'skills' => [['name' => 'Python', 'category' => 'language', 'evidence' => 'repo']],
            'experiences' => [['title' => '캡스톤', 'role' => '', 'period' => '', 'description' => '', 'source' => 'pdf']], 'strengths' => ['분석'], 'next_steps' => ['통계 보강'],
        ]]);

        return $p;
    }

    public function test_포트폴리오가_없으면_공통_추천(): void
    {
        $advisor = Mockery::mock(TrendAdvisorInterface::class);
        $advisor->shouldNotReceive('recommend');
        $out = $this->service(null, $advisor)->forUser(3);

        $this->assertSame('general', $out['source']);
        $this->assertFalse($out['has_portfolio']);
        $this->assertSame('공통 강의', $out['items'][0]['title']);
    }

    public function test_포트폴리오가_있으면_맞춤_추천을_만들어_하루_캐시하고_객관적_항목만_보낸다(): void
    {
        $advisor = Mockery::mock(TrendAdvisorInterface::class);
        $advisor->shouldReceive('available')->andReturn(true);
        $advisor->shouldReceive('recommend')->once()->with(Mockery::on(function ($profile) {
            return $profile['skills'] === ['Python'] && $profile['to_improve'] === ['통계 보강'] && ! array_key_exists('headline', $profile);
        }), Mockery::on(fn ($trend) => $trend['hot_skills'] === ['Python'] && $trend['insights'] === ['AI 증가']))
            ->andReturn(['learning' => [['type' => 'certificate', 'title' => 'ADsP', 'provider' => 'dataq', 'query' => 'ADsP', 'reason' => '통계 보강']]]);

        $service = $this->service($this->portfolio(), $advisor);
        $first = $service->forUser(3);
        $second = $service->forUser(3); // 캐시 — AI 를 다시 부르지 않는다

        $this->assertSame('personal', $first['source']);
        $this->assertSame('ADsP', $first['items'][0]['title']);
        $this->assertSame($first, $second);
    }

    public function test_AI_가_실패하면_공통_추천으로_대신하고_한동안_다시_부르지_않는다(): void
    {
        $advisor = Mockery::mock(TrendAdvisorInterface::class);
        $advisor->shouldReceive('available')->andReturn(true);
        $advisor->shouldReceive('recommend')->once()->andThrow(new TrendAdvisorException('busy'));

        $service = $this->service($this->portfolio(), $advisor);
        $out = $service->forUser(3);
        $service->forUser(3);

        $this->assertSame('general', $out['source']);
        $this->assertTrue($out['has_portfolio']);
    }
}
