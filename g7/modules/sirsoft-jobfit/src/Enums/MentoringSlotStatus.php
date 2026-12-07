<?php

namespace Modules\Sirsoft\Jobfit\Enums;

/**
 * 멘토링 일정 제안 상태
 */
enum MentoringSlotStatus: string
{
    case Proposed = 'proposed';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Withdrawn = 'withdrawn';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
