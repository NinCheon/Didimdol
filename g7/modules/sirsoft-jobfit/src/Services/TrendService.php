<?php

namespace Modules\Sirsoft\Jobfit\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Modules\Sirsoft\Jobfit\Enums\InternshipCategory;
use Modules\Sirsoft\Jobfit\Enums\InternshipStatus;
use Modules\Sirsoft\Jobfit\Models\JobfitInternship;
use Modules\Sirsoft\Jobfit\Models\JobfitTrendReport;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitInternshipRepositoryInterface;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitTrendReportRepositoryInterface;
use Modules\Sirsoft\Jobfit\Services\Trend\TrendAdvisorException;
use Modules\Sirsoft\Jobfit\Services\Trend\TrendAdvisorInterface;
use Modules\Sirsoft\Jobfit\Services\Trend\TrendAnalysis;
use Modules\Sirsoft\Jobfit\Services\Trend\TrendStatsBuilder;
use Modules\Sirsoft\Jobfit\Support\SiteDate;

/**
 * 정부출연연구기관 채용 트렌드 분석 — 하루 한 번 (sirsoft-jobfit:analyze-trends, 서버 cron)
 *
 * 1) 최근 90일 공고(기관 게시판·잡알리오, 숨김 포함)를 집계한다 (TrendStatsBuilder — 숫자의 단일 출처)
 * 2) Claude 가 집계와 공고 요약을 읽어 한 줄 요약·눈여겨볼 점·주목 역량·누구에게나 맞는 학습 추천을 쓴다
 * 3) 날짜별로 한 건 저장한다. AI 가 실패하면 집계만 저장하고(stats_only) 화면은 숫자만 보여 준다
 */
class TrendService
{
    /** 집계에 읽을 최근 공고 수 상한 */
    public const ROW_LIMIT = 1000;

    /** AI 에 보낼 공고 요약 수 */
    public const DIGEST_LIMIT = 120;

    public function __construct(
        private JobfitInternshipRepositoryInterface $internships,
        private JobfitTrendReportRepositoryInterface $reports,
        private TrendStatsBuilder $builder,
        private TrendAdvisorInterface $advisor,
    ) {}

    /**
     * 오늘의 트렌드를 분석해 저장합니다.
     *
     * @param  bool  $force  오늘 분석이 이미 있어도 다시 한다
     * @param  callable(string): void|null  $progress
     */
    public function analyze(?CarbonImmutable $today = null, bool $force = false, ?callable $progress = null): JobfitTrendReport
    {
        $today ??= SiteDate::today();
        $existing = $this->reports->findByDate($today);
        if ($existing !== null && ! $force && $existing->status === JobfitTrendReport::STATUS_READY) {
            $progress && $progress("오늘({$today->toDateString()}) 분석이 이미 있어 건너뜀 (--force 로 다시)");

            return $existing;
        }

        $rows = $this->internships->recentForTrend($today->subDays(TrendStatsBuilder::WINDOW_DAYS), self::ROW_LIMIT);
        $stats = $this->builder->build($rows, $today);
        $progress && $progress("집계: 최근 {$stats['window_days']}일 공고 {$stats['total']}건 · 접수 중 {$stats['open_now']}건");

        $analysis = null;
        $model = null;
        if ($stats['total'] > 0 && $this->advisor->available()) {
            try {
                $analysis = TrendAnalysis::normalize($this->advisor->analyze($stats, $this->digests($rows)));
                $model = $this->advisor->model();
                $progress && $progress('AI 분석: '.$analysis['headline']);
            } catch (TrendAdvisorException $e) {
                Log::error('정출연 트렌드 AI 분석 실패 — 집계만 저장합니다', ['reason' => $e->reason]);
                $progress && $progress("! AI 분석 실패({$e->reason}) — 집계만 저장");
            }
        }

        return $this->reports->saveForDate($today, [
            'stats' => $stats,
            'analysis' => $analysis,
            'status' => $analysis !== null ? JobfitTrendReport::STATUS_READY : JobfitTrendReport::STATUS_STATS_ONLY,
            'model' => $model,
            'generated_at' => CarbonImmutable::now(),
        ]);
    }

    /**
     * 가장 최근 분석 (없으면 null).
     */
    public function latest(): ?JobfitTrendReport
    {
        return $this->reports->latest();
    }

    /**
     * 화면용 — 가장 최근 분석.
     *
     * @return array<string, mixed>|null
     */
    public function latestView(): ?array
    {
        $report = $this->latest();
        if ($report === null) {
            return null;
        }

        return [
            'report_date' => $report->report_date->toDateString(),
            'status' => $report->status,
            'stats' => $report->stats,
            'analysis' => $report->analysis,
            'generated_at' => $report->generated_at?->toIso8601String(),
        ];
    }

    /**
     * AI 에 보낼 공고 요약 — 기관·구분·분야·제목과 요건 일부.
     *
     * @param  iterable<JobfitInternship>  $rows
     * @return list<array<string, mixed>>
     */
    public function digests(iterable $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            $status = $row->status instanceof InternshipStatus ? $row->status : InternshipStatus::tryFrom((string) $row->status);
            $out[] = [
                'institute' => (string) $row->institute_name,
                'category' => $row->category instanceof InternshipCategory ? $row->category->value : (string) $row->category,
                'fields' => array_values((array) ($row->fields ?? [])),
                'title' => mb_substr((string) $row->title, 0, 120),
                'posted_on' => $row->posted_on instanceof \DateTimeInterface ? $row->posted_on->format('Y-m-d') : (string) $row->posted_on,
                'bachelor_ok' => $status !== InternshipStatus::Hidden,
                'requirements' => self::requirementsExcerpt($row->content_summary),
            ];
            if (count($out) >= self::DIGEST_LIMIT) {
                break;
            }
        }

        return $out;
    }

    /**
     * 공고 정리 결과에서 자격·우대·업무 문장만 뽑아 짧게 이어 붙입니다.
     */
    public static function requirementsExcerpt(mixed $summary, int $max = 320): string
    {
        if (! is_array($summary)) {
            return '';
        }
        $parts = [];
        $walk = function (mixed $node, ?string $key) use (&$walk, &$parts): void {
            if (is_array($node)) {
                foreach ($node as $k => $v) {
                    $walk($v, is_string($k) ? $k : $key);
                }

                return;
            }
            if (is_string($node) && in_array($key, ['requirements', 'preferred', 'eligibility', 'majors', 'duties', 'education'], true)) {
                $text = trim((string) preg_replace('/\s+/u', ' ', $node));
                if ($text !== '' && ! in_array($text, $parts, true)) {
                    $parts[] = $text;
                }
            }
        };
        $walk($summary, null);

        return mb_substr(implode(' / ', $parts), 0, $max);
    }
}
