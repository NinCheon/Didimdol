<?php

namespace Plugins\Sirsoft\SocialLogin\Repositories;

use Illuminate\Support\Collection;
use Plugins\Sirsoft\SocialLogin\Models\SocialAccount;
use Plugins\Sirsoft\SocialLogin\Repositories\Contracts\SocialAccountRepositoryInterface;

class SocialAccountRepository implements SocialAccountRepositoryInterface
{
    public function findByProviderUid(string $provider, string $providerUserId): ?SocialAccount
    {
        return SocialAccount::query()
            ->where('provider', $provider)
            ->where('provider_user_id', $providerUserId)
            ->first();
    }

    public function findForUser(int $userId, string $provider): ?SocialAccount
    {
        return SocialAccount::query()
            ->where('user_id', $userId)
            ->where('provider', $provider)
            ->first();
    }

    public function listForUser(int $userId): Collection
    {
        return SocialAccount::query()
            ->where('user_id', $userId)
            ->orderBy('provider')
            ->get(['id', 'user_id', 'provider', 'email', 'name', 'linked_at', 'last_login_at']);
    }

    public function create(array $data): SocialAccount
    {
        return SocialAccount::query()->create($data);
    }

    public function touchLogin(SocialAccount $account): void
    {
        $account->forceFill(['last_login_at' => now()])->save();
    }

    public function delete(SocialAccount $account): void
    {
        $account->delete();
    }

    public function deleteForUser(int $userId): void
    {
        SocialAccount::query()->where('user_id', $userId)->delete();
    }
}
