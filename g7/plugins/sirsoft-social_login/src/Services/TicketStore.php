<?php

namespace Plugins\Sirsoft\SocialLogin\Services;

use App\Contracts\Extension\CacheInterface;
use Illuminate\Support\Str;

/**
 * 일회용 값 보관 (state · 로그인 확인값 · 가입 확인값 · 연결 시작값)
 *
 * 원래 값은 저장하지 않고 해시를 키로 쓴다 — 캐시 저장소가 노출돼도 값을 재사용할 수 없다.
 * 꺼낼 때 지우므로(take) 같은 값은 한 번만 쓸 수 있다.
 */
class TicketStore
{
    /** 위조 방지 state — 제공자 로그인 화면에 머무는 시간 */
    public const STATE_TTL = 600;

    /** 로그인 확인값 — 콜백 직후 화면이 곧바로 교환한다 */
    public const LOGIN_TTL = 120;

    /** 가입 확인값 — 사용자가 가입 양식을 채우는 시간 */
    public const SIGNUP_TTL = 1800;

    /** 계정 연결 시작값 — 마이페이지에서 버튼을 누른 직후 이동 */
    public const LINK_TTL = 120;

    public function __construct(
        private CacheInterface $cache,
    ) {}

    /**
     * 값을 새로 만들어 저장하고 원래 값을 돌려줍니다.
     *
     * @param  string  $kind  종류 (state/login/signup/link)
     * @param  array<string, mixed>  $payload  함께 보관할 내용
     * @param  int  $ttl  유효 시간(초)
     */
    public function issue(string $kind, array $payload, int $ttl): string
    {
        $value = Str::random(48);
        $this->cache->put($this->key($kind, $value), $payload, $ttl);

        return $value;
    }

    /**
     * 꺼내고 지웁니다 (한 번만 쓸 수 있다).
     *
     * @return array<string, mixed>|null 보관한 내용, 없거나 만료면 null
     */
    public function take(string $kind, string $value): ?array
    {
        $payload = $this->peek($kind, $value);
        if ($payload !== null) {
            $this->cache->forget($this->key($kind, $value));
        }

        return $payload;
    }

    /**
     * 지우지 않고 읽습니다 (가입 양식 미리 채우기).
     *
     * @return array<string, mixed>|null 보관한 내용
     */
    public function peek(string $kind, string $value): ?array
    {
        if ($value === '' || strlen($value) > 128) {
            return null;
        }
        $payload = $this->cache->get($this->key($kind, $value));

        return is_array($payload) ? $payload : null;
    }

    private function key(string $kind, string $value): string
    {
        return 'social_login.'.$kind.'.'.hash('sha256', $value);
    }
}
