<?php

namespace Modules\Sirsoft\Jobfit\Services\Internship;

use Modules\Sirsoft\Jobfit\Enums\InternshipTarget;

/**
 * 공고 본문에서 지원 대상(재학생·졸업예정자·학사 졸업자)을 찾는다.
 *
 * 자격 요건 문단 근처의 표현만 본다. 확인되지 않으면 빈 배열 — 화면은 「원문 확인」으로 표시한다.
 */
class TargetDetector
{
    /**
     * 본문에서 지원 대상을 찾습니다.
     *
     * @param  string  $text  공고 본문 (평문)
     * @return array<int, string> InternshipTarget 값 목록
     */
    public function detect(string $text): array
    {
        $text = preg_replace('/\s+/u', '', $text) ?? '';
        $targets = [];

        if (preg_match('/(학부|대학)\(?[^)]{0,6}\)?(의)?\d?학년이상재학|재학중|재학생|휴학생/u', $text)) {
            $targets[] = InternshipTarget::Enrolled->value;
        }
        if (preg_match('/졸업예정/u', $text)) {
            $targets[] = InternshipTarget::Expected->value;
        }
        if (preg_match('/학사(학위)?(취득|소지|졸업)|졸업자|기졸업|대졸/u', $text)) {
            $targets[] = InternshipTarget::Graduate->value;
        }

        return $targets;
    }
}
