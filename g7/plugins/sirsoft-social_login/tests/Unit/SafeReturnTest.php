<?php

namespace Plugins\Sirsoft\SocialLogin\Tests\Unit;

use Plugins\Sirsoft\SocialLogin\Services\SocialLoginService;
use Plugins\Sirsoft\SocialLogin\Tests\PluginTestCase;

/**
 * 로그인 뒤 돌아갈 경로 — 사이트 내부 경로만 (열린 리다이렉트 방지)
 */
class SafeReturnTest extends PluginTestCase
{
    public function test_사이트_내부_경로는_그대로_둔다(): void
    {
        foreach (['/', '/jobfit', '/jobs?field=it&page=2', '/mypage'] as $path) {
            $this->assertSame($path, SocialLoginService::safeReturn($path), $path);
        }
    }

    public function test_외부_주소와_우회_표기는_홈으로_바꾼다(): void
    {
        foreach ([null, '', 'https://evil.com', '//evil.com/x', '/\\evil.com', "/\tevil", 'javascript:alert(1)', '/auth/social#ticket=x', str_repeat('/a', 300)] as $path) {
            $this->assertSame('/', SocialLoginService::safeReturn($path), var_export($path, true));
        }
    }
}
