<?php

namespace Modules\Sirsoft\Jobfit\Enums;

/**
 * 인턴 공고 공개 상태
 */
enum InternshipStatus: string
{
    /** 관리자 확인 대기 (사용자 화면 비노출) */
    case Pending = 'pending';

    /** 공개 */
    case Published = 'published';

    /** 숨김 (수집 대상이 아니거나 잘못 분류된 공고) */
    case Hidden = 'hidden';

    /**
     * 상태 라벨을 반환합니다.
     *
     * @return string 다국어 라벨
     */
    public function label(): string
    {
        return __('sirsoft-jobfit::messages.internship.status.'.$this->value);
    }

    /**
     * 허용 값 목록을 반환합니다.
     *
     * @return array<int, string> 상태 값 목록
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
