<?php

namespace Plugins\Sirsoft\SocialLogin\Repositories\Contracts;

use Plugins\Sirsoft\SocialLogin\Models\SocialMember;

interface SocialMemberRepositoryInterface
{
    /**
     * 간편 가입 기록을 찾습니다.
     */
    public function findByUser(int $userId): ?SocialMember;

    /**
     * 간편 가입 기록을 만듭니다.
     */
    public function create(int $userId, string $provider): SocialMember;

    /**
     * 본인이 비밀번호를 정했다고 기록합니다 (기록이 없으면 아무 일도 하지 않는다).
     */
    public function markPasswordSet(int $userId): void;

    /**
     * 간편 가입 기록을 지웁니다.
     */
    public function deleteForUser(int $userId): void;
}
