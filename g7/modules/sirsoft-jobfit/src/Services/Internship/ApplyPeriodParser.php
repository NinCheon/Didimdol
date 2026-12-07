<?php

namespace Modules\Sirsoft\Jobfit\Services\Internship;

use Carbon\CarbonImmutable;

/**
 * 공고 본문·제목에서 접수 기간을 찾는다.
 *
 * 기관마다 표기가 다르다: 「2026. 6. 10.(수)~6. 24.(수)」, 「2026 년 5 월 12 일 ( 화 ) ~ 5 월 26 일」,
 * 「2026-11-05 ~ 2026-11-19」. 마감일에 연도가 없으면 시작일의 연도를 쓰고, 그 결과가 시작일보다
 * 앞이면 다음 해로 본다. 찾지 못하면 null — 추측해서 채우지 않는다.
 */
class ApplyPeriodParser
{
    /** 접수 기간을 가리키는 표지어 */
    private const LABEL = '(?:원서\s*접수\s*기간|지원서\s*접수\s*기간|접수\s*기간|접수\s*일정|모집\s*기간|서류\s*접수|원서\s*접수|지원\s*기간|신청\s*기간)';

    /** 연도가 있는 날짜 */
    private const FULL = '(20\d{2})\s*[.\-\/년]\s*(\d{1,2})\s*[.\-\/월]\s*(\d{1,2})\s*일?\.?';

    /** 연도가 선택인 날짜 */
    private const PART = '(?:(20\d{2})\s*[.\-\/년]\s*)?(\d{1,2})\s*[.\-\/월]\s*(\d{1,2})\s*일?\.?';

    /** 날짜 뒤 요일·시각 같은 꼬리 (「(수)」, 「15:00」) */
    private const TAIL = '(?:\s*\(\s*[^)]{1,6}\s*\))?(?:\s*\d{1,2}\s*:\s*\d{2})?';

    /**
     * 텍스트에서 접수 기간을 찾습니다.
     *
     * @param  string  $text  공고 본문 또는 제목 (태그 제거된 평문)
     * @param  bool  $requireLabel  true 면 「접수기간」 같은 표지어 뒤의 기간만 인정 (본문용)
     * @return array{start: CarbonImmutable, end: CarbonImmutable}|null 기간
     */
    public function parse(string $text, bool $requireLabel = true): ?array
    {
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';
        $range = self::FULL.self::TAIL.'\s*[~∼〜\-–]\s*'.self::PART.self::TAIL;
        $pattern = $requireLabel
            ? '/'.self::LABEL.'[^0-9]{0,40}'.$range.'/u'
            : '/'.$range.'/u';

        if (! preg_match_all($pattern, $text, $matches, PREG_SET_ORDER)) {
            return null;
        }

        foreach ($matches as $m) {
            $period = $this->toPeriod((int) $m[1], (int) $m[2], (int) $m[3], $m[4] !== '' ? (int) $m[4] : null, (int) $m[5], (int) $m[6]);
            if ($period !== null) {
                return $period;
            }
        }

        return null;
    }

    /**
     * 날짜 조각을 기간으로 만듭니다. 유효하지 않거나 너무 긴 기간(120일 초과)은 버린다.
     *
     * @return array{start: CarbonImmutable, end: CarbonImmutable}|null 기간
     */
    private function toPeriod(int $sy, int $sm, int $sd, ?int $ey, int $em, int $ed): ?array
    {
        if (! checkdate($sm, $sd, $sy)) {
            return null;
        }
        $start = CarbonImmutable::create($sy, $sm, $sd)->startOfDay();

        $year = $ey ?? $sy;
        if (! checkdate($em, $ed, $year)) {
            return null;
        }
        $end = CarbonImmutable::create($year, $em, $ed)->startOfDay();
        if ($ey === null && $end->lessThan($start)) {
            $end = $end->addYear();
        }

        if ($end->lessThan($start) || $start->diffInDays($end) > 120) {
            return null;
        }

        return ['start' => $start, 'end' => $end];
    }
}
