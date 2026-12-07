<?php

namespace Plugins\Sirsoft\SocialLogin\Tests\Unit;

use Plugins\Sirsoft\SocialLogin\Enums\SocialProvider;
use Plugins\Sirsoft\SocialLogin\Services\OAuthClient;
use Plugins\Sirsoft\SocialLogin\Services\SocialLoginException;
use Plugins\Sirsoft\SocialLogin\Tests\PluginTestCase;

/**
 * 제공자 응답 → 공통 프로필. 이메일은 제공자가 확인했다고 밝힌 것만 쓴다.
 */
class OAuthProfileTest extends PluginTestCase
{
    public function test_카카오_확인된_이메일만_쓴다(): void
    {
        $client = new OAuthClient;
        $verified = $client->toProfile(SocialProvider::Kakao, ['id' => 123, 'kakao_account' => [
            'email' => 'A@Example.com', 'is_email_verified' => true, 'is_email_valid' => true, 'profile' => ['nickname' => '디딤'],
        ]]);
        $this->assertSame('123', $verified->providerUserId);
        $this->assertSame('a@example.com', $verified->email);
        $this->assertSame('디딤', $verified->name);

        $unverified = $client->toProfile(SocialProvider::Kakao, ['id' => 124, 'kakao_account' => [
            'email' => 'b@example.com', 'is_email_verified' => false, 'is_email_valid' => true,
        ]]);
        $this->assertNull($unverified->email);

        // 비즈 앱이 아니라 이메일 동의항목이 없는 경우
        $noEmail = $client->toProfile(SocialProvider::Kakao, ['id' => 125, 'properties' => ['nickname' => '닉']]);
        $this->assertNull($noEmail->email);
        $this->assertSame('닉', $noEmail->name);
    }

    public function test_닉네임과_프로필_사진을_읽고_카카오_기본_이미지는_뺀다(): void
    {
        $client = new OAuthClient;
        $kakao = $client->toProfile(SocialProvider::Kakao, ['id' => 9, 'kakao_account' => ['profile' => [
            'nickname' => '디딤이', 'profile_image_url' => 'http://k.kakaocdn.net/dn/x/img_640x640.jpg', 'is_default_image' => false,
        ]]]);
        $this->assertSame('디딤이', $kakao->nickname);
        $this->assertSame('https://k.kakaocdn.net/dn/x/img_640x640.jpg', $kakao->avatarUrl);

        $default = $client->toProfile(SocialProvider::Kakao, ['id' => 10, 'kakao_account' => ['profile' => [
            'nickname' => '기본', 'profile_image_url' => 'http://k.kakaocdn.net/dn/default.jpg', 'is_default_image' => true,
        ]]]);
        $this->assertNull($default->avatarUrl);

        $google = $client->toProfile(SocialProvider::Google, ['sub' => 'g', 'name' => '홍길동', 'given_name' => '길동', 'picture' => 'https://lh3.googleusercontent.com/a/x=s96-c']);
        $this->assertSame('홍길동', $google->name);
        $this->assertSame('길동', $google->nickname);
        $this->assertSame('https://lh3.googleusercontent.com/a/x=s96-c', $google->avatarUrl);

        // 허용되지 않은 호스트의 사진 주소는 버린다
        $this->assertNull($client->toProfile(SocialProvider::Google, ['sub' => 'h', 'picture' => 'https://evil.com/a.jpg'])->avatarUrl);
    }

    public function test_구글은_email_verified_가_참일_때만_이메일을_쓴다(): void
    {
        $client = new OAuthClient;
        $this->assertSame('c@gmail.com', $client->toProfile(SocialProvider::Google, ['sub' => 's1', 'email' => 'c@gmail.com', 'email_verified' => true, 'name' => 'C'])->email);
        $this->assertNull($client->toProfile(SocialProvider::Google, ['sub' => 's2', 'email' => 'd@gmail.com', 'email_verified' => false])->email);
    }

    public function test_식별자가_없으면_제공자_오류다(): void
    {
        $this->expectException(SocialLoginException::class);
        (new OAuthClient)->toProfile(SocialProvider::Google, ['email' => 'x@gmail.com']);
    }

    public function test_인가_주소에_state_와_redirect_uri_를_싣고_카카오는_scope_를_보내지_않는다(): void
    {
        $creds = ['client_id' => 'cid', 'client_secret' => 'sec', 'redirect_uri' => 'https://your-domain.example/plugins/sirsoft-social_login/kakao/callback'];
        $kakao = (new OAuthClient)->authorizeUrl(SocialProvider::Kakao, $creds, 'st');
        $this->assertStringStartsWith('https://kauth.kakao.com/oauth/authorize?', $kakao);
        parse_str(parse_url($kakao, PHP_URL_QUERY), $q);
        $this->assertSame(['response_type' => 'code', 'client_id' => 'cid', 'redirect_uri' => $creds['redirect_uri'], 'state' => 'st'], $q);
        $this->assertStringNotContainsString('sec', $kakao);

        parse_str(parse_url((new OAuthClient)->authorizeUrl(SocialProvider::Google, $creds, 'st'), PHP_URL_QUERY), $g);
        $this->assertSame('openid email profile', $g['scope']);
    }
}
