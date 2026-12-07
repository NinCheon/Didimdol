<?php

namespace Modules\Sirsoft\Jobfit\Services\Trend;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Modules\Sirsoft\Jobfit\Enums\InternshipCategory;
use Modules\Sirsoft\Jobfit\Enums\InternshipStatus;
use Modules\Sirsoft\Jobfit\Models\JobfitInternship;
use Modules\Sirsoft\Jobfit\Services\Internship\InstituteCatalog;
use Modules\Sirsoft\Jobfit\Services\Portfolio\PortfolioSummary;

/**
 * 최근 공고로 채용 흐름을 집계한다 — 숫자는 여기서만 만들고, AI 는 이 숫자를 읽어 문장만 쓴다
 *
 * 공고 목록은 상한이 있는 최근 공고(게시일 최신순)이고, 이 클래스는 DB 를 모른다(테스트가 같은 입력으로 같은 결과를 본다).
 */
final class TrendStatsBuilder
{
    /** 분석 대상 기간(일) */
    public const WINDOW_DAYS = 90;

    /** 주별 추이로 보여 줄 주 수 (월요일 시작 — 로케일에 따라 주 시작 요일이 바뀌지 않게) */
    public const WEEKS = 8;

    /**
     * @param  iterable<JobfitInternship>  $postings  최근 공고 (WINDOW_DAYS 안)
     * @param  CarbonImmutable  $today  사이트 기준 오늘
     * @return array<string, mixed>
     */
    public function build(iterable $postings, CarbonImmutable $today): array
    {
        $byCategory = array_fill_keys(InternshipCategory::values(), 0);
        $byField = array_fill_keys(PortfolioSummary::FIELDS, 0);
        $byInstitute = [];
        $byRegion = [];
        $weekly = [];
        $weekStart = $today->startOfWeek(CarbonInterface::MONDAY);
        for ($i = self::WEEKS - 1; $i >= 0; $i--) {
            $weekly[$weekStart->subWeeks($i)->toDateString()] = 0;
        }

        $total = 0;
        $open = 0;
        $bachelor = 0;
        $graduateOnly = 0;
        $newThisWeek = 0;
        $closingSoon = [];
        $sources = [];

        foreach ($postings as $p) {
            $total++;
            $category = $p->category instanceof InternshipCategory ? $p->category->value : (string) $p->category;
            if (isset($byCategory[$category])) {
                $byCategory[$category]++;
            }
            foreach ((array) ($p->fields ?? []) as $field) {
                if (isset($byField[$field])) {
                    $byField[$field]++;
                }
            }
            $code = (string) $p->institute_code;
            if (! isset($byInstitute[$code])) {
                $byInstitute[$code] = ['code' => $code, 'name' => (string) (InstituteCatalog::get($code)['name'] ?? $p->institute_name), 'count' => 0];
            }
            $byInstitute[$code]['count']++;
            if ($p->region) {
                $byRegion[(string) $p->region] = ($byRegion[(string) $p->region] ?? 0) + 1;
            }
            $sources[(string) $p->source] = ($sources[(string) $p->source] ?? 0) + 1;

            $status = $p->status instanceof InternshipStatus ? $p->status : InternshipStatus::tryFrom((string) $p->status);
            if ($status === InternshipStatus::Hidden) {
                $graduateOnly++;
            } else {
                $bachelor++;
            }

            $posted = $this->date($p->posted_on);
            if ($posted !== null) {
                $week = $posted->startOfWeek(CarbonInterface::MONDAY)->toDateString();
                if (array_key_exists($week, $weekly)) {
                    $weekly[$week]++;
                }
                if ($posted->greaterThanOrEqualTo($today->subDays(6))) {
                    $newThisWeek++;
                }
            }

            $end = $this->date($p->apply_end_on);
            if ($end !== null && $end->greaterThanOrEqualTo($today)) {
                $open++;
                if ($status === InternshipStatus::Published && $end->lessThanOrEqualTo($today->addDays(7))) {
                    $closingSoon[] = [
                        'id' => (int) $p->id,
                        'title' => mb_substr((string) $p->title, 0, 80),
                        'institute' => $byInstitute[$code]['name'],
                        'apply_end_on' => $end->toDateString(),
                        'd_day' => (int) $today->diffInDays($end),
                    ];
                }
            }
        }

        usort($byInstitute, fn ($a, $b) => [$b['count'], $a['name']] <=> [$a['count'], $b['name']]);
        arsort($byRegion);
        usort($closingSoon, fn ($a, $b) => [$a['apply_end_on'], $a['id']] <=> [$b['apply_end_on'], $b['id']]);
        // 같은 수면 분야 어휘 순서 (결과가 실행마다 같도록)
        $order = array_flip(PortfolioSummary::FIELDS);
        uksort($byField, fn ($a, $b) => [$byField[$b], $order[$a]] <=> [$byField[$a], $order[$b]]);

        $weeklyList = [];
        foreach ($weekly as $start => $count) {
            $weeklyList[] = ['week_start' => $start, 'count' => $count];
        }
        $half = intdiv(self::WEEKS, 2);
        $recent = array_sum(array_column(array_slice($weeklyList, $half), 'count'));
        $earlier = array_sum(array_column(array_slice($weeklyList, 0, $half), 'count'));

        return [
            'window_days' => self::WINDOW_DAYS,
            'as_of' => $today->toDateString(),
            'total' => $total,
            'open_now' => $open,
            'new_this_week' => $newThisWeek,
            'bachelor_eligible' => $bachelor,
            'graduate_only' => $graduateOnly,
            'by_category' => $byCategory,
            'by_field' => array_filter($byField),
            'top_fields' => array_slice(array_keys(array_filter($byField)), 0, 3),
            'top_institutes' => array_slice($byInstitute, 0, 6),
            'top_regions' => array_slice($byRegion, 0, 5, true),
            'weekly' => $weeklyList,
            // 최근 4주와 그 앞 4주를 견준 흐름 (up/down/flat)
            'momentum' => $recent > $earlier * 1.15 ? 'up' : ($recent < $earlier * 0.85 ? 'down' : 'flat'),
            'closing_soon' => array_slice($closingSoon, 0, 5),
            'sources' => $sources,
        ];
    }

    private function date(mixed $value): ?CarbonImmutable
    {
        if ($value instanceof \DateTimeInterface) {
            return CarbonImmutable::instance($value)->startOfDay();
        }
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}/', $value)) {
            return CarbonImmutable::parse(substr($value, 0, 10))->startOfDay();
        }

        return null;
    }
}
