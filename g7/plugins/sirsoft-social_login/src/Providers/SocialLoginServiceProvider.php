<?php

namespace Plugins\Sirsoft\SocialLogin\Providers;

use App\Extension\BasePluginServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Plugins\Sirsoft\SocialLogin\Repositories\Contracts\SocialAccountRepositoryInterface;
use Plugins\Sirsoft\SocialLogin\Repositories\Contracts\SocialMemberRepositoryInterface;
use Plugins\Sirsoft\SocialLogin\Repositories\SocialAccountRepository;
use Plugins\Sirsoft\SocialLogin\Repositories\SocialMemberRepository;
use Plugins\Sirsoft\SocialLogin\Services\TicketStore;

class SocialLoginServiceProvider extends BasePluginServiceProvider
{
    /** 라우트가 쓰는 요청 제한기 이름 */
    public const LIMITER_FLOW = 'sirsoft-social_login.flow';

    public const LIMITER_ACCOUNT = 'sirsoft-social_login.account';

    protected string $pluginIdentifier = 'sirsoft-social_login';

    protected array $repositories = [
        SocialAccountRepositoryInterface::class => SocialAccountRepository::class,
        SocialMemberRepositoryInterface::class => SocialMemberRepository::class,
    ];

    /** CacheInterface 를 이 플러그인 도메인으로 주입받는 서비스 */
    protected array $cacheServices = [
        TicketStore::class,
    ];

    public function boot(): void
    {
        parent::boot();

        // 이름 있는 제한기를 쓴다. 이름 없는 throttle:N,M 은 사이트 전체 경로가 IP별 계수기 하나를 공유해,
        // 페이지를 몇 번 연 것만으로 한도가 차서 간편 로그인 첫 클릭이 429 가 된다.
        RateLimiter::for(self::LIMITER_FLOW, fn (Request $request) => Limit::perMinute(30)->by('social-flow|'.$request->ip()));
        RateLimiter::for(self::LIMITER_ACCOUNT, fn (Request $request) => Limit::perMinute(30)->by('social-account|'.($request->user()?->getAuthIdentifier() ?? $request->ip())));
    }
}
