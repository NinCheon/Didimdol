<?php

namespace Plugins\Sirsoft\SocialLogin\Services;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\Enums\UserStatus;
use App\Extension\HookManager;
use App\Models\User;

/**
 * 간편 로그인 세션(토큰) 발급
 *
 * 코어 AuthService 의 토큰 발급은 비공개라 여기서 발급하되, 코어 로그인과 **같은 문을 지난다**:
 * 잠금 → 계정 상태(활성만) → 2단계 인증 → 토큰 수명 → core.auth.after_login 훅.
 * 하나라도 빠지면 간편 로그인이 그 통제의 우회로가 된다. 코어가 이 문을 바꾸면 여기도 함께 맞춘다
 * (AGENTS.md 「수정 시 동반 의무」).
 */
class SocialSessionIssuer
{
    public function __construct(
        private UserRepositoryInterface $users,
    ) {}

    /**
     * 로그인할 수 있는 계정인지 확인합니다.
     *
     * @throws SocialLoginException account_locked / account_inactive / two_factor_required
     */
    public function assertCanLogin(User $user): void
    {
        if ((bool) g7_core_settings('security.login_attempt_enabled', true) && $this->users->isLocked($user)) {
            throw new SocialLoginException('account_locked', 423);
        }

        if ($user->status !== UserStatus::Active->value) {
            throw new SocialLoginException('account_inactive', 403);
        }

        // 2단계 인증 사이트에서 간편 로그인으로 세션을 열면 2단계가 없는 것과 같다 — 막고 이메일 로그인을 안내한다.
        // (코어 판정과 같게: 코드를 받을 이메일이 있는 계정만 2단계 대상)
        if ((bool) g7_core_settings('security.two_factor_auth', false) && filled($user->email)) {
            throw new SocialLoginException('two_factor_required', 403);
        }
    }

    /**
     * 토큰을 발급합니다.
     *
     * @param  string  $provider  사용한 제공자 (로그인 기록용)
     * @return array{user: User, token: string, token_type: string}
     *
     * @throws SocialLoginException 로그인할 수 없는 계정
     */
    public function issue(User $user, string $provider): array
    {
        $this->assertCanLogin($user);

        $lifetime = (int) g7_core_settings('security.auth_token_lifetime', 30);
        $expiresAt = $lifetime === 0 ? null : now()->addMinutes($lifetime);
        $token = $user->createToken('auth-token', ['*'], $expiresAt)->plainTextToken;

        HookManager::doAction('core.auth.after_login', $user, [
            'email' => $user->email,
            'login_time' => now(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'via' => 'social:'.$provider,
        ]);

        return ['user' => $user, 'token' => $token, 'token_type' => 'Bearer'];
    }
}
