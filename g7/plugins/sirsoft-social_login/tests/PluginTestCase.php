<?php

namespace Plugins\Sirsoft\SocialLogin\Tests;

use Tests\TestCase;

/**
 * 간편 로그인 플러그인 테스트 베이스 — 플러그인 클래스 오토로드만 담당한다 (단위 테스트는 DB 를 쓰지 않는다)
 */
abstract class PluginTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $base = dirname(__DIR__);
        spl_autoload_register(static function (string $class) use ($base): void {
            $prefix = 'Plugins\\Sirsoft\\SocialLogin\\';
            if (! str_starts_with($class, $prefix)) {
                return;
            }
            $file = $base.'/src/'.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
            if (is_file($file)) {
                require_once $file;
            }
        });
    }
}
