<?php

namespace Plugins\Sirsoft\SocialLogin;

use App\Extension\AbstractPlugin;
use Plugins\Sirsoft\SocialLogin\Listeners\UserLifecycleListener;

/**
 * 간편 로그인 (카카오 · 구글)
 *
 * 화면 주소(/auth/social)는 사용자 템플릿이 소유하고, 이 플러그인은 서버 흐름·관리자 설정과
 * 로그인/가입/마이페이지에 끼워 넣는 버튼 조각(resources/extensions)을 소유한다.
 */
class Plugin extends AbstractPlugin
{
    /**
     * @return array<class-string>
     */
    public function getHookListeners(): array
    {
        return [
            UserLifecycleListener::class,
        ];
    }

    /**
     * 설정 스키마 — Client ID·Secret 은 여기 넣거나 서버 .env(KAKAO_CLIENT_ID 등)에 둔다. 여기 값이 우선.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getSettingsSchema(): array
    {
        $schema = [];
        foreach (['kakao' => ['카카오', 'Kakao'], 'google' => ['구글', 'Google']] as $key => [$ko, $en]) {
            $schema[$key.'_enabled'] = [
                'type' => 'boolean',
                'default' => true,
                'label' => ['ko' => $ko.' 로그인 사용', 'en' => 'Enable '.$en.' login'],
            ];
            $schema[$key.'_client_id'] = [
                'type' => 'string',
                'default' => '',
                'label' => ['ko' => $ko.' Client ID', 'en' => $en.' Client ID'],
                'hint' => ['ko' => '비워 두면 서버 .env 의 값을 씁니다.', 'en' => 'Leave empty to use the server .env value.'],
            ];
            $schema[$key.'_client_secret'] = [
                'type' => 'string',
                'default' => '',
                'sensitive' => true,
                'label' => ['ko' => $ko.' Client Secret', 'en' => $en.' Client Secret'],
                'hint' => ['ko' => '비워 두면 서버 .env 의 값을 씁니다.', 'en' => 'Leave empty to use the server .env value.'],
            ];
        }

        return $schema;
    }

    /**
     * @return array<string, mixed>
     */
    public function getConfigValues(): array
    {
        return [
            'kakao_enabled' => true,
            'kakao_client_id' => '',
            'kakao_client_secret' => '',
            'google_enabled' => true,
            'google_client_id' => '',
            'google_client_secret' => '',
        ];
    }
}
