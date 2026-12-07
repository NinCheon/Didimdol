<?php

namespace Plugins\Sirsoft\SocialLogin\Tests\Unit;

use Plugins\Sirsoft\SocialLogin\Tests\PluginTestCase;

/**
 * 라우트는 이름 있는 제한기만 쓴다
 *
 * 이름 없는 throttle:N,M 은 사이트 전체 경로가 IP별 계수기 하나를 공유한다 — 페이지를 몇 번 연 것만으로
 * 한도가 차서 간편 로그인 첫 클릭이 429 가 되던 결함의 회귀 방지.
 */
class RouteThrottleTest extends PluginTestCase
{
    public function test_라우트에_이름_없는_throttle_이_없다(): void
    {
        foreach (['web.php', 'api.php'] as $file) {
            $source = (string) file_get_contents(dirname(__DIR__, 2).'/src/routes/'.$file);
            $this->assertSame(0, preg_match("/throttle:\\d/", $source), $file);
            $this->assertSame(1, preg_match('/throttle:sirsoft-social_login\./', $source), $file);
        }
    }
}
