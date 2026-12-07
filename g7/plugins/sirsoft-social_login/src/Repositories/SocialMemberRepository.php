<?php

namespace Plugins\Sirsoft\SocialLogin\Repositories;

use Plugins\Sirsoft\SocialLogin\Models\SocialMember;
use Plugins\Sirsoft\SocialLogin\Repositories\Contracts\SocialMemberRepositoryInterface;

class SocialMemberRepository implements SocialMemberRepositoryInterface
{
    public function findByUser(int $userId): ?SocialMember
    {
        return SocialMember::query()->where('user_id', $userId)->first();
    }

    public function create(int $userId, string $provider): SocialMember
    {
        return SocialMember::query()->create(['user_id' => $userId, 'signed_up_via' => $provider, 'password_set' => false]);
    }

    public function markPasswordSet(int $userId): void
    {
        SocialMember::query()->where('user_id', $userId)->update(['password_set' => true]);
    }

    public function deleteForUser(int $userId): void
    {
        SocialMember::query()->where('user_id', $userId)->delete();
    }
}
