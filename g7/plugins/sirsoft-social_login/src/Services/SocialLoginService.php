<?php

namespace Plugins\Sirsoft\SocialLogin\Services;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\Models\User;
use App\Services\AuthService;
use App\Services\IdentityPolicyService;
use Illuminate\Support\Str;
use Plugins\Sirsoft\SocialLogin\DTO\SocialProfile;
use Plugins\Sirsoft\SocialLogin\Enums\SocialProvider;
use Plugins\Sirsoft\SocialLogin\Repositories\Contracts\SocialAccountRepositoryInterface;
use Plugins\Sirsoft\SocialLogin\Repositories\Contracts\SocialMemberRepositoryInterface;

/**
 * 간편 로그인 흐름
 *
 *  [로그인] 버튼 → redirect(): state 발급 → 제공자 로그인 → callback(): state 확인 → 사용자 정보
 *     ├ 연결된 계정    → 로그인 확인값 → 화면이 exchange() 로 토큰 받음
 *     ├ 확인된 이메일이 이미 회원 → email_exists (자동 연결하지 않는다)
 *     └ 처음           → 가입 확인값 → 화면이 signup() 으로 가입 (이메일 없으면 입력받음)
 *  [연결] 마이페이지 → startLink(): 연결 시작값 → redirect() → callback(): 로그인한 회원에 연결
 *
 * 콜백 결과는 /auth/social#… 로 보낸다. 주소의 # 뒤는 서버 접속 기록·Referer 에 남지 않는다.
 */
class SocialLoginService
{
    /** 결과를 받는 사용자 화면 (sirsoft-basic 템플릿 소유) */
    public const RESULT_PATH = '/auth/social';

    public function __construct(
        private SocialCredentials $credentials,
        private OAuthClient $oauth,
        private TicketStore $tickets,
        private SocialSessionIssuer $sessions,
        private SocialAccountRepositoryInterface $accounts,
        private SocialMemberRepositoryInterface $members,
        private UserRepositoryInterface $users,
        private AuthService $authService,
        private IdentityPolicyService $policies,
        private ProfileImageImporter $images,
    ) {}

    /**
     * 제공자 로그인 화면으로 보낼 주소와 state 를 만듭니다.
     *
     * @param  string|null  $return  로그인 뒤 돌아갈 사이트 내부 경로
     * @param  string|null  $linkToken  마이페이지에서 받은 연결 시작값 (있으면 연결 흐름)
     * @return array{url: string, state: string}
     *
     * @throws SocialLoginException disabled / ticket_invalid
     */
    public function redirect(SocialProvider $provider, ?string $return, ?string $linkToken, ?string $memberType = null): array
    {
        $creds = $this->usableCredentials($provider);

        $intent = 'login';
        $userId = null;
        if ($linkToken !== null && $linkToken !== '') {
            $link = $this->tickets->take('link', $linkToken);
            if ($link === null || ($link['provider'] ?? null) !== $provider->value) {
                throw new SocialLoginException('ticket_invalid');
            }
            $intent = 'link';
            $userId = (int) $link['user_id'];
            $return = $link['return'] ?? $return;
        }

        $state = $this->tickets->issue('state', [
            'provider' => $provider->value,
            'intent' => $intent,
            'user_id' => $userId,
            'return' => self::safeReturn($return),
            // 회원가입 화면에서 고른 회원 유형 (가입 양식의 기본값으로만 쓴다 — 가입 때 다시 검증된다)
            'member_type' => in_array($memberType, ['user', 'mentor'], true) ? $memberType : null,
        ], TicketStore::STATE_TTL);

        return ['url' => $this->oauth->authorizeUrl($provider, $creds, $state), 'state' => $state];
    }

    /**
     * 제공자가 돌려보낸 요청을 처리하고, 화면에 넘길 결과(# 뒤 값)를 돌려줍니다.
     *
     * @param  array<string, mixed>  $query  콜백 쿼리 (code, state, error)
     * @param  string|null  $cookieState  브라우저 쿠키에 둔 state (로그인 CSRF 방지)
     * @return array<string, string> 결과 (ticket / signup / linked / error, return)
     */
    public function callback(SocialProvider $provider, array $query, ?string $cookieState): array
    {
        try {
            $state = (string) ($query['state'] ?? '');
            // 쿠키와 다르면 남이 시작한 로그인을 이 브라우저가 이어받는 것이다 — 그 state 는 쓰지 않고 버린다
            if ($state === '' || $cookieState === null || ! hash_equals($cookieState, $state)) {
                throw new SocialLoginException('state_invalid');
            }
            $payload = $this->tickets->take('state', $state);
            if ($payload === null || ($payload['provider'] ?? null) !== $provider->value) {
                throw new SocialLoginException('state_invalid');
            }
            $return = self::safeReturn($payload['return'] ?? null);

            if (! empty($query['error'])) {
                throw new SocialLoginException('denied');
            }
            $code = (string) ($query['code'] ?? '');
            if ($code === '') {
                throw new SocialLoginException('provider_error');
            }

            $profile = $this->oauth->fetchProfile($provider, $this->usableCredentials($provider), $code);

            return ($payload['intent'] ?? 'login') === 'link'
                ? $this->completeLink((int) $payload['user_id'], $profile, $return)
                : $this->completeLogin($profile, $return, $payload['member_type'] ?? null);
        } catch (SocialLoginException $e) {
            return ['error' => $e->errorCode, 'provider' => $provider->value, 'return' => $return ?? '/'];
        }
    }

    /**
     * 로그인 확인값을 토큰으로 바꿉니다.
     *
     * @return array{user: User, token: string, token_type: string}
     *
     * @throws SocialLoginException ticket_invalid / 로그인할 수 없는 계정
     */
    public function exchange(string $ticket): array
    {
        $payload = $this->tickets->take('login', $ticket);
        $user = $payload !== null ? $this->users->findById((int) $payload['user_id']) : null;
        if ($user === null) {
            throw new SocialLoginException('ticket_invalid');
        }

        $account = $this->accounts->findForUser($user->id, (string) $payload['provider']);
        if ($account === null) {
            throw new SocialLoginException('ticket_invalid');
        }

        $session = $this->sessions->issue($user, (string) $payload['provider']);
        $this->accounts->touchLogin($account);

        return $session;
    }

    /**
     * 가입 양식을 미리 채울 값.
     *
     * @return array{provider: string, name: ?string, nickname: ?string, avatar_url: ?string, email: ?string, email_locked: bool, email_verification_required: bool, member_type: ?string}
     *
     * @throws SocialLoginException ticket_invalid
     */
    public function signupPreview(string $signupTicket): array
    {
        $payload = $this->tickets->peek('signup', $signupTicket);
        if ($payload === null) {
            throw new SocialLoginException('ticket_invalid');
        }
        $profile = SocialProfile::fromArray($payload['profile']);

        return [
            'provider' => $profile->provider->value,
            'name' => $profile->name,
            'nickname' => $profile->nickname,
            // 제공자 이미지 서버 주소 (가입 양식 미리보기). 가입하며 「프로필로 사용」 을 고르면 서버가 받아 저장한다
            'avatar_url' => $profile->avatarUrl,
            'email' => $profile->email,
            // 제공자가 확인해 준 이메일은 바꿀 수 없다 — 바꿀 수 있으면 「확인된 이메일」 이라는 근거가 사라진다
            'email_locked' => $profile->email !== null,
            // 사이트가 가입 이메일 인증(core.auth.signup_before_submit)을 켰으면 간편 가입도 같은 인증을 거친다 —
            // 코어 가입 훅(AssertIdentityVerifiedBeforeRegister)이 토큰 없는 가입을 거부하므로 화면이 미리 알아야 한다
            'email_verification_required' => $this->signupVerificationRequired(),
            'member_type' => $payload['member_type'] ?? null,
        ];
    }

    /**
     * 간편 가입. 코어 가입(AuthService::register)을 그대로 거친다 — 약관 동의 기록·기본 역할·가입 정책·
     * 가입 훅이 일반 가입과 같다. 비밀번호는 임의값이며, 회원은 비밀번호 찾기로 정할 수 있다.
     *
     * @param  array<string, mixed>  $data  검증된 가입 값 (signup_ticket 포함)
     * @return array{user: User, token: string, token_type: string}
     *
     * @throws SocialLoginException ticket_invalid / already_linked / email_exists
     */
    public function signup(array $data): array
    {
        $ticket = (string) $data['signup_ticket'];
        $payload = $this->tickets->peek('signup', $ticket);
        if ($payload === null) {
            throw new SocialLoginException('ticket_invalid');
        }
        $profile = SocialProfile::fromArray($payload['profile']);

        if ($this->accounts->findByProviderUid($profile->provider->value, $profile->providerUserId) !== null) {
            throw new SocialLoginException('already_linked');
        }

        $email = $profile->email ?? mb_strtolower(trim((string) $data['email']));
        if ($this->users->findByEmail($email) !== null) {
            throw new SocialLoginException('email_exists');
        }

        $useAvatar = (bool) ($data['use_avatar'] ?? false);
        unset($data['signup_ticket'], $data['use_avatar']);
        $password = Str::password(48);
        $result = $this->authService->register([
            ...$data,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
            'language' => $data['language'] ?? app()->getLocale(),
        ]);

        $this->link($result['user']->id, $profile);
        $this->members->create($result['user']->id, $profile->provider->value);
        $this->tickets->take('signup', $ticket);

        // 프로필 사진은 본인이 고른 경우에만, 실패해도 가입은 끝난 것으로 둔다
        if ($useAvatar && $profile->avatarUrl !== null) {
            $this->images->import($result['user'], $profile->avatarUrl);
        }

        return $result;
    }

    /**
     * 가입 이메일 인증 정책이 켜져 있는지 (일반 가입과 같은 판정).
     */
    public function signupVerificationRequired(): bool
    {
        $policy = $this->policies->resolve('route', 'api.auth.register', ['signup_stage' => 'before_submit', 'http_method' => 'POST']);

        return $policy !== null && (bool) $policy->enabled;
    }

    /**
     * 마이페이지 「연결하기」 — 연결 시작 주소를 만듭니다.
     *
     * @throws SocialLoginException disabled / provider_linked
     */
    public function startLink(User $user, SocialProvider $provider): string
    {
        $this->usableCredentials($provider);
        if ($this->accounts->findForUser($user->id, $provider->value) !== null) {
            throw new SocialLoginException('provider_linked');
        }

        $token = $this->tickets->issue('link', [
            'user_id' => $user->id,
            'provider' => $provider->value,
            'return' => '/mypage',
        ], TicketStore::LINK_TTL);

        return '/plugins/'.SocialCredentials::PLUGIN.'/'.$provider->value.'/redirect?'.http_build_query(['link' => $token]);
    }

    /**
     * 회원의 연결 현황.
     *
     * @return array{providers: array<int, array<string, mixed>>, can_unlink_last: bool}
     */
    public function accountsFor(User $user): array
    {
        $linked = $this->accounts->listForUser($user->id)->keyBy(fn ($a) => $a->provider->value);
        $member = $this->members->findByUser($user->id);

        $providers = [];
        foreach (SocialProvider::cases() as $provider) {
            $account = $linked->get($provider->value);
            $providers[] = [
                'provider' => $provider->value,
                'available' => $this->credentials->available($provider),
                'linked' => $account !== null,
                'email' => $account?->email,
                'linked_at' => $account?->linked_at?->toIso8601String(),
                'last_login_at' => $account?->last_login_at?->toIso8601String(),
            ];
        }

        return [
            'providers' => $providers,
            'can_unlink_last' => $member === null || $member->password_set,
        ];
    }

    /**
     * 연결 해제. 간편 가입 회원이 비밀번호를 정하지 않았으면 마지막 연결은 해제할 수 없다 (로그인 수단이 사라진다).
     *
     * @return bool 해제했으면 true, 연결이 없으면 false
     *
     * @throws SocialLoginException last_login_method
     */
    public function unlink(User $user, SocialProvider $provider): bool
    {
        $account = $this->accounts->findForUser($user->id, $provider->value);
        if ($account === null) {
            return false;
        }

        $member = $this->members->findByUser($user->id);
        if ($member !== null && ! $member->password_set && $this->accounts->listForUser($user->id)->count() <= 1) {
            throw new SocialLoginException('last_login_method');
        }

        $this->accounts->delete($account);

        return true;
    }

    /**
     * 사이트 내부 경로만 허용합니다. 외부 주소·프로토콜 상대(//)·역슬래시·제어문자는 홈으로 바꾼다
     * (브라우저는 /\evil.com 을 외부 주소로 해석한다).
     */
    public static function safeReturn(?string $return): string
    {
        $return = (string) $return;
        if ($return === '' || strlen($return) > 500 || preg_match('/[\x00-\x1f\\\\]/', $return)) {
            return '/';
        }
        if (! str_starts_with($return, '/') || str_starts_with($return, '//') || str_starts_with($return, '/auth/social')) {
            return '/';
        }

        return $return;
    }

    /**
     * @return array{client_id: string, client_secret: string, redirect_uri: string}
     *
     * @throws SocialLoginException disabled
     */
    private function usableCredentials(SocialProvider $provider): array
    {
        $creds = $this->credentials->enabled($provider) ? $this->credentials->get($provider) : null;
        if ($creds === null) {
            throw new SocialLoginException('disabled', 404);
        }

        return $creds;
    }

    /**
     * @return array<string, string>
     *
     * @throws SocialLoginException
     */
    private function completeLogin(SocialProfile $profile, string $return, ?string $memberType = null): array
    {
        $account = $this->accounts->findByProviderUid($profile->provider->value, $profile->providerUserId);
        if ($account !== null) {
            $user = $this->users->findById($account->user_id);
            if ($user === null) {
                throw new SocialLoginException('ticket_invalid');
            }
            $this->sessions->assertCanLogin($user);

            $ticket = $this->tickets->issue('login', ['user_id' => $user->id, 'provider' => $profile->provider->value], TicketStore::LOGIN_TTL);

            return ['ticket' => $ticket, 'return' => $return];
        }

        // 확인된 이메일이 이미 회원이면 자동으로 합치지 않는다 — 기존 계정으로 로그인한 뒤 마이페이지에서 연결
        if ($profile->email !== null && $this->users->findByEmail($profile->email) !== null) {
            throw new SocialLoginException('email_exists');
        }

        $ticket = $this->tickets->issue('signup', ['profile' => $profile->toArray(), 'return' => $return, 'member_type' => $memberType], TicketStore::SIGNUP_TTL);

        return ['signup' => $ticket, 'provider' => $profile->provider->value, 'return' => $return];
    }

    /**
     * @return array<string, string>
     *
     * @throws SocialLoginException
     */
    private function completeLink(int $userId, SocialProfile $profile, string $return): array
    {
        $user = $this->users->findById($userId);
        if ($user === null) {
            throw new SocialLoginException('ticket_invalid');
        }

        $existing = $this->accounts->findByProviderUid($profile->provider->value, $profile->providerUserId);
        if ($existing !== null && $existing->user_id !== $user->id) {
            throw new SocialLoginException('already_linked');
        }
        if ($existing === null) {
            if ($this->accounts->findForUser($user->id, $profile->provider->value) !== null) {
                throw new SocialLoginException('provider_linked');
            }
            $this->link($user->id, $profile);
        }

        return ['linked' => $profile->provider->value, 'return' => $return];
    }

    private function link(int $userId, SocialProfile $profile): void
    {
        $this->accounts->create([
            'user_id' => $userId,
            'provider' => $profile->provider->value,
            'provider_user_id' => $profile->providerUserId,
            'email' => $profile->email,
            'name' => $profile->name,
            'linked_at' => now(),
        ]);
    }
}
