<?php

namespace Modules\Sirsoft\Jobfit\Services;

use App\Contracts\Repositories\RoleRepositoryInterface;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Modules\Sirsoft\Jobfit\Enums\MemberType;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\MemberRoleRepositoryInterface;

/**
 * 디딤돌 회원 유형 (일반 사용자 · 멘토)
 */
class MemberTypeService
{
    public function __construct(
        private RoleRepositoryInterface $roles,
        private MemberRoleRepositoryInterface $memberRoles,
    ) {}

    /**
     * 가입 때 고른 유형을 적용합니다. 멘토면 멘토 역할을 덧붙인다 (일반 사용자 역할은 코어 가입이 이미 준다).
     */
    public function applyOnSignup(User $user, ?string $type): void
    {
        if ($type !== MemberType::Mentor->value) {
            return;
        }

        $role = $this->roles->findByIdentifier(MemberType::MENTOR_ROLE);
        if ($role === null) {
            Log::error('멘토 역할이 없어 멘토로 가입한 회원에게 역할을 주지 못했습니다', ['user_id' => $user->id]);

            return;
        }
        $this->memberRoles->attachRole($user, $role->id);
    }

    /**
     * 회원 유형.
     */
    public function typeOf(User $user): MemberType
    {
        return $this->memberRoles->hasRole($user, MemberType::MENTOR_ROLE) ? MemberType::Mentor : MemberType::User;
    }

    /**
     * 멘토 이상(멘토·매니저·관리자)인지 — 마이페이지 마일리지 탭 등 멘토 화면의 기준.
     */
    public function isMentorOrAbove(User $user): bool
    {
        return $user->hasPermission(MemberType::MENTOR_PERMISSION);
    }
}
