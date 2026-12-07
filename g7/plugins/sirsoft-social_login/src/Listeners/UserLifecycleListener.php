<?php

namespace Plugins\Sirsoft\SocialLogin\Listeners;

use App\Contracts\Extension\HookListenerInterface;
use App\Models\User;
use Plugins\Sirsoft\SocialLogin\Repositories\Contracts\SocialAccountRepositoryInterface;
use Plugins\Sirsoft\SocialLogin\Repositories\Contracts\SocialMemberRepositoryInterface;

/**
 * 회원 수명주기에 맞춰 간편 로그인 연결을 정리한다
 *
 * - 삭제(before_delete) · 탈퇴(after_withdraw): 연결을 지운다. DB CASCADE 에 기대지 않는다.
 *   탈퇴 회원의 카카오 계정이 그대로 남으면 같은 카카오 계정으로 다시 가입할 수 없다.
 *   삭제는 사용자 행 삭제와 같은 트랜잭션 안에서 실행되도록 sync 로 둔다 (큐로 미루면 FK 가 삭제를 막는다).
 * - 비밀번호 변경(after_password_changed): 간편 가입 회원이 비밀번호를 정했다고 기록 → 마지막 연결도 해제할 수 있게 된다.
 */
class UserLifecycleListener implements HookListenerInterface
{
    public function __construct(
        private SocialAccountRepositoryInterface $accounts,
        private SocialMemberRepositoryInterface $members,
    ) {}

    public static function getSubscribedHooks(): array
    {
        return [
            'core.user.before_delete' => ['method' => 'removeLinks', 'priority' => 10, 'sync' => true],
            'core.user.after_withdraw' => ['method' => 'removeLinks', 'priority' => 10, 'sync' => true],
            'core.auth.after_password_changed' => ['method' => 'markPasswordSet', 'priority' => 10],
        ];
    }

    public function handle(...$args): void {}

    /**
     * 회원의 간편 로그인 연결과 가입 기록을 지웁니다.
     */
    public function removeLinks(User $user): void
    {
        $this->accounts->deleteForUser($user->id);
        $this->members->deleteForUser($user->id);
    }

    /**
     * 본인이 비밀번호를 정했다고 기록합니다.
     */
    public function markPasswordSet(User $user): void
    {
        $this->members->markPasswordSet($user->id);
    }
}
