<?php

namespace Plugins\Sirsoft\SocialLogin\Tests\Unit;

use Plugins\Sirsoft\SocialLogin\Services\ProfileImageImporter;
use Plugins\Sirsoft\SocialLogin\Tests\PluginTestCase;

/**
 * 프로필 사진 주소 — 제공자 이미지 서버만 허용 (서버가 받는 주소라 SSRF 차단)
 */
class ProfileImageImporterTest extends PluginTestCase
{
    public function test_카카오_구글_이미지_서버만_허용한다(): void
    {
        foreach ([
            'https://k.kakaocdn.net/dn/abc/img_640x640.jpg',
            'http://img1.kakaocdn.net/thumb/R640x640/x.jpg',
            'https://lh3.googleusercontent.com/a/ACg8ocK=s96-c',
        ] as $url) {
            $this->assertTrue(ProfileImageImporter::isAllowedUrl($url), $url);
        }
        foreach ([
            'https://kakaocdn.net/x.jpg',                       // 접미사만 같고 하위 도메인이 없음
            'https://evil.com/k.kakaocdn.net/x.jpg',
            'https://k.kakaocdn.net.evil.com/x.jpg',
            'https://user@k.kakaocdn.net/x.jpg',
            'https://k.kakaocdn.net:8443/x.jpg',
            'ftp://lh3.googleusercontent.com/a',
            'http://169.254.169.254/latest/meta-data',
            'file:///etc/passwd',
        ] as $url) {
            $this->assertFalse(ProfileImageImporter::isAllowedUrl($url), $url);
        }
    }

    public function test_http_주소는_https_로_올린다(): void
    {
        $this->assertSame('https://k.kakaocdn.net/a.jpg', ProfileImageImporter::normalizeUrl('http://k.kakaocdn.net/a.jpg'));
    }
}
