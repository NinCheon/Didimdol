<?php

namespace Modules\Sirsoft\Jobfit\Enums;

/**
 * 멘토링 미팅룸 상태
 */
enum MentoringRoomStatus: string
{
    /** 일정 조율 중 — 멘티·멘토가 시간을 제안하고 있다 */
    case Scheduling = 'scheduling';

    /** 일정 확정 — 정한 시간에 두 사람이 미팅룸에 들어갈 수 있다 */
    case Confirmed = 'confirmed';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
