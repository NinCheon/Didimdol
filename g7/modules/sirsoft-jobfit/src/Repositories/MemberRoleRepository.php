<?php

namespace Modules\Sirsoft\Jobfit\Repositories;

use App\Models\User;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\MemberRoleRepositoryInterface;

class MemberRoleRepository implements MemberRoleRepositoryInterface
{
    public function attachRole(User $user, int $roleId): void
    {
        $user->roles()->syncWithoutDetaching([$roleId]);
        // 역할이 바뀌면 권한 캐시를 비운다 (코어 가입·역할 변경과 같은 후처리)
        $user->flushPermissionCaches();
    }

    public function hasRole(User $user, string $roleIdentifier): bool
    {
        return $user->hasRole($roleIdentifier);
    }
}
