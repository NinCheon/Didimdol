<?php

namespace Modules\Sirsoft\Jobfit\Console\Commands;

use Illuminate\Console\Command;
use Modules\Sirsoft\Jobfit\Models\JobfitTrendReport;
use Modules\Sirsoft\Jobfit\Services\TrendService;

/**
 * 정부출연연구기관 채용 트렌드를 분석해 저장합니다 (하루 한 번 — 공고 수집 뒤에 서버 cron 이 실행).
 *
 * 최근 90일 공고를 집계하고 Claude 가 흐름·주목 역량·학습 추천을 정리한다. 홈 배너가 가장 최근 분석을 보여 준다.
 * 오늘 분석이 이미 있으면 건너뛴다 (--force 로 다시).
 *
 * @example php artisan sirsoft-jobfit:analyze-trends
 * @example php artisan sirsoft-jobfit:analyze-trends --force
 */
class AnalyzeTrendsCommand extends Command
{
    protected $signature = 'sirsoft-jobfit:analyze-trends
                            {--force : 오늘 분석이 이미 있어도 다시 분석}';

    protected $description = '정부출연연구기관 채용 공고의 흐름을 집계·AI 분석해 홈 배너용 트렌드로 저장합니다.';

    public function __construct(
        private TrendService $trendService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $report = $this->trendService->analyze(force: (bool) $this->option('force'), progress: fn (string $line) => $this->line($line));

        if ($report->status === JobfitTrendReport::STATUS_READY) {
            $this->info(sprintf('트렌드 분석 저장 (%s) — %s', $report->report_date->toDateString(), $report->analysis['headline'] ?? ''));
        } else {
            $this->warn(sprintf('트렌드 집계만 저장 (%s) — AI 분석은 하지 못했습니다', $report->report_date->toDateString()));
        }

        return Command::SUCCESS;
    }
}
