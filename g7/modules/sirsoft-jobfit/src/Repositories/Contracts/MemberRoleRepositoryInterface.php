<?php

namespace Modules\Sirsoft\Jobfit\Repositories\Contracts;

use App\Models\User;

interface MemberRoleRepositoryInterface
{
    /**
     * 회원에게 역할을 덧붙입니다 (기존 역할은 그대로 둔다).
     */
    public function attachRole(User $user, int $roleId): void;

    /**
     * 회원이 역할을 가졌는지.
     */
    public function hasRole(User $user, string $roleIdentifier): bool;
}
