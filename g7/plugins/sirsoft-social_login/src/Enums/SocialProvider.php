<?php

namespace Plugins\Sirsoft\SocialLogin\Enums;

/**
 * 간편 로그인 제공자
 *
 * 각 제공자의 OAuth 2.0 주소와 요청 범위를 한 곳에 둔다. 카카오는 scope 를 보내지 않는다 —
 * 콘솔의 「동의항목」 에 설정된 것만 요청되며, 설정하지 않은 범위를 보내면 KOE205 오류가 난다.
 */
enum SocialProvider: string
{
    case Kakao = 'kakao';
    case Google = 'google';

    /**
     * 로그인(인가) 화면 주소.
     */
    public function authorizeUrl(): string
    {
        return match ($this) {
            self::Kakao => 'https://kauth.kakao.com/oauth/authorize',
            self::Google => 'https://accounts.google.com/o/oauth2/v2/auth',
        };
    }

    /**
     * 인가 코드 → 액세스 토큰 교환 주소.
     */
    public function tokenUrl(): string
    {
        return match ($this) {
            self::Kakao => 'https://kauth.kakao.com/oauth/token',
            self::Google => 'https://oauth2.googleapis.com/token',
        };
    }

    /**
     * 사용자 정보 주소.
     */
    public function profileUrl(): string
    {
        return match ($this) {
            self::Kakao => 'https://kapi.kakao.com/v2/user/me',
            self::Google => 'https://openidconnect.googleapis.com/v1/userinfo',
        };
    }

    /**
     * 인가 요청에 덧붙일 값.
     *
     * @return array<string, string>
     */
    public function extraAuthorizeParams(): array
    {
        return match ($this) {
            self::Kakao => [],
            self::Google => ['scope' => 'openid email profile', 'prompt' => 'select_account'],
        };
    }

    /**
     * 허용 값 목록.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
