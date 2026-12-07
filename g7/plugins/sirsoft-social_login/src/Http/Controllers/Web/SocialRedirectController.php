<?php

namespace Plugins\Sirsoft\SocialLogin\Http\Controllers\Web;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Plugins\Sirsoft\SocialLogin\Enums\SocialProvider;
use Plugins\Sirsoft\SocialLogin\Services\SocialCredentials;
use Plugins\Sirsoft\SocialLogin\Services\SocialLoginException;
use Plugins\Sirsoft\SocialLogin\Services\SocialLoginService;
use Plugins\Sirsoft\SocialLogin\Services\TicketStore;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * 브라우저가 직접 오가는 두 주소 (화면 전체 이동)
 *
 *  GET /plugins/sirsoft-social_login/{provider}/redirect  → 제공자 로그인 화면으로
 *  GET /plugins/sirsoft-social_login/{provider}/callback  → 제공자가 돌려보내는 곳 (콘솔에 등록한 Redirect URI)
 */
class SocialRedirectController extends Controller
{
    /** 이 브라우저가 시작한 로그인임을 증명하는 쿠키 (state 와 같은 값) */
    private const STATE_COOKIE = 'g7_social_state';

    public function __construct(
        private SocialLoginService $service,
    ) {}

    public function redirect(Request $request, string $provider): RedirectResponse
    {
        $provider = SocialProvider::from($provider);

        try {
            $result = $this->service->redirect($provider, $request->query('return'), $request->query('link'), $request->query('member_type'));
        } catch (SocialLoginException $e) {
            return $this->toResult(['error' => $e->errorCode, 'provider' => $provider->value]);
        }

        return redirect()->away($result['url'])->withCookie($this->stateCookie($result['state'], TicketStore::STATE_TTL / 60));
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        $provider = SocialProvider::from($provider);
        // 쿠키는 암호화되어 있다 (web 미들웨어의 EncryptCookies 가 풀어 준다)
        $result = $this->service->callback($provider, $request->query(), $request->cookie(self::STATE_COOKIE));

        return $this->toResult($result)->withCookie($this->stateCookie('', -1));
    }

    /**
     * 결과 화면(/auth/social)으로 보냅니다. 값은 # 뒤에 실어 서버 기록·Referer 에 남지 않게 한다.
     *
     * @param  array<string, string>  $result  결과
     */
    private function toResult(array $result): RedirectResponse
    {
        return redirect()->to(SocialLoginService::RESULT_PATH.'#'.http_build_query($result, '', '&', PHP_QUERY_RFC3986));
    }

    private function stateCookie(string $value, int|float $minutes): Cookie
    {
        // SameSite=Lax: 제공자에서 돌아오는 최상위 GET 이동에는 실리고, 다른 사이트가 몰래 보내는 요청에는 실리지 않는다
        return cookie(self::STATE_COOKIE, $value, (int) $minutes, '/plugins/'.SocialCredentials::PLUGIN, null, null, true, false, 'lax');
    }
}
