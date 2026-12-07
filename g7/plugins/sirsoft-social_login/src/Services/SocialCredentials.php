<?php

namespace Plugins\Sirsoft\SocialLogin\Services;

use App\Services\PluginSettingsService;
use Dotenv\Dotenv;
use Plugins\Sirsoft\SocialLogin\Enums\SocialProvider;
use Throwable;

/**
 * 제공자 키(Client ID·Secret·Redirect URI) 해석
 *
 * 우선순위: ① 관리자 플러그인 설정(시크릿은 암호화 저장) → ② 서버 .env (KAKAO_CLIENT_ID 등).
 *
 * .env 는 env() 로 읽지 않는다. 확장 수명주기마다 설정 캐시(config:cache)가 다시 구워지고, 캐시가
 * 있으면 Laravel 이 .env 를 불러오지 않아 실행 중 env() 는 항상 null 이 된다 — 키가 있는데도
 * 「사용할 수 없음」 이 되는 조용한 결함이다. 그래서 .env 파일을 직접 해석한다(값은 실행당 한 번).
 */
class SocialCredentials
{
    public const PLUGIN = 'sirsoft-social_login';

    /** @var array<string, string>|null .env 해석 결과 (실행당 1회) */
    private ?array $envFile = null;

    public function __construct(
        private PluginSettingsService $settings,
    ) {}

    /**
     * 제공자를 쓸 수 있는지 (사용 설정 + 키 모두 있음).
     */
    public function available(SocialProvider $provider): bool
    {
        return $this->enabled($provider) && $this->get($provider) !== null;
    }

    /**
     * 관리자 설정의 사용 여부.
     */
    public function enabled(SocialProvider $provider): bool
    {
        return (bool) $this->settings->get(self::PLUGIN, $provider->value.'_enabled', true);
    }

    /**
     * 제공자 키를 돌려줍니다. Client ID·Secret 중 하나라도 없으면 null.
     *
     * @return array{client_id: string, client_secret: string, redirect_uri: string}|null
     */
    public function get(SocialProvider $provider): ?array
    {
        $prefix = strtoupper($provider->value);
        $clientId = $this->value($provider->value.'_client_id', $prefix.'_CLIENT_ID');
        $clientSecret = $this->value($provider->value.'_client_secret', $prefix.'_CLIENT_SECRET');

        if ($clientId === '' || $clientSecret === '') {
            return null;
        }

        return [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $this->redirectUri($provider),
        ];
    }

    /**
     * 콜백 주소. 제공자 콘솔에 등록하는 외부 주소라 요청 스킴·호스트가 아니라 설정 앵커(app.url)를 쓴다
     * (프록시 뒤에서 요청 기준으로 만들면 http:// 가 되어 등록 주소와 어긋난다).
     */
    public function redirectUri(SocialProvider $provider): string
    {
        $fromEnv = $this->envValue(strtoupper($provider->value).'_REDIRECT_URI');

        return $fromEnv !== ''
            ? $fromEnv
            : rtrim((string) config('app.url'), '/').'/plugins/'.self::PLUGIN.'/'.$provider->value.'/callback';
    }

    /**
     * 키가 어디서 오는지 (관리자 화면 안내용 — 값은 내보내지 않는다).
     *
     * @return array<string, array{enabled: bool, configured: bool, source: string|null, redirect_uri: string}>
     */
    public function status(): array
    {
        $result = [];
        foreach (SocialProvider::cases() as $provider) {
            $fromSettings = $this->settingValue($provider->value.'_client_id') !== '';
            $creds = $this->get($provider);
            $result[$provider->value] = [
                'enabled' => $this->enabled($provider),
                'configured' => $creds !== null,
                'source' => $creds === null ? null : ($fromSettings ? 'settings' : 'env'),
                'redirect_uri' => $this->redirectUri($provider),
            ];
        }

        return $result;
    }

    private function value(string $settingKey, string $envKey): string
    {
        $fromSettings = $this->settingValue($settingKey);

        return $fromSettings !== '' ? $fromSettings : $this->envValue($envKey);
    }

    private function settingValue(string $key): string
    {
        return trim((string) $this->settings->get(self::PLUGIN, $key, ''));
    }

    private function envValue(string $key): string
    {
        if ($this->envFile === null) {
            $this->envFile = [];
            try {
                $path = base_path('.env');
                if (is_readable($path)) {
                    $this->envFile = Dotenv::parse((string) file_get_contents($path));
                }
            } catch (Throwable) {
                $this->envFile = [];
            }
        }

        return trim((string) ($this->envFile[$key] ?? ''));
    }
}
