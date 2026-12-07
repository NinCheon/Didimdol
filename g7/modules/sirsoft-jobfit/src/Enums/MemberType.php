<?php

namespace Modules\Sirsoft\Jobfit\Enums;

/**
 * 디딤돌 회원 유형 (가입할 때 고른다)
 *
 * 멘토는 「일반 사용자」 역할을 그대로 두고 멘토 역할(sirsoft-jobfit.mentor)을 하나 더 가진다 —
 * 역할의 권한은 합쳐지므로 멘토는 항상 일반 사용자 권한 + 멘토 권한이다.
 */
enum MemberType: string
{
    case User = 'user';
    case Mentor = 'mentor';

    /** 멘토 역할 식별자 */
    public const MENTOR_ROLE = 'sirsoft-jobfit.mentor';

    /** 멘토 이상(멘토·매니저·관리자)이 가지는 권한 */
    public const MENTOR_PERMISSION = 'sirsoft-jobfit.mentor.access';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
