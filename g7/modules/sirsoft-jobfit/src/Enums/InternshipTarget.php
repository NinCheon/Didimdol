<?php

namespace Modules\Sirsoft\Jobfit\Enums;

/**
 * 인턴 공고 지원 대상 (원문 본문에서 확인된 것만 기록)
 */
enum InternshipTarget: string
{
    /** 학부 재학생 */
    case Enrolled = 'enrolled';

    /** 졸업예정자 */
    case Expected = 'expected';

    /** 학사 졸업자 */
    case Graduate = 'graduate';

    /**
     * 허용 값 목록을 반환합니다.
     *
     * @return array<int, string> 대상 값 목록
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
