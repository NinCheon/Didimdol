<?php

namespace Plugins\Sirsoft\SocialLogin\Repositories\Contracts;

use Illuminate\Support\Collection;
use Plugins\Sirsoft\SocialLogin\Models\SocialAccount;

interface SocialAccountRepositoryInterface
{
    /**
     * 제공자 쪽 식별자로 연결을 찾습니다.
     */
    public function findByProviderUid(string $provider, string $providerUserId): ?SocialAccount;

    /**
     * 회원의 특정 제공자 연결을 찾습니다.
     */
    public function findForUser(int $userId, string $provider): ?SocialAccount;

    /**
     * 회원의 모든 연결 (회원당 제공자 수만큼이라 상한이 정해져 있다).
     *
     * @return Collection<int, SocialAccount>
     */
    public function listForUser(int $userId): Collection;

    /**
     * 연결을 만듭니다.
     *
     * @param  array<string, mixed>  $data  저장할 값
     */
    public function create(array $data): SocialAccount;

    /**
     * 마지막 간편 로그인 시각을 기록합니다.
     */
    public function touchLogin(SocialAccount $account): void;

    /**
     * 연결을 해제합니다.
     */
    public function delete(SocialAccount $account): void;

    /**
     * 회원의 모든 연결을 지웁니다 (탈퇴·삭제).
     */
    public function deleteForUser(int $userId): void;
}
