<?php

namespace Modules\Sirsoft\Jobfit\Tests;

use Tests\TestCase;

abstract class ModuleTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $moduleBasePath = dirname(__DIR__);

        spl_autoload_register(static function (string $class) use ($moduleBasePath): void {
            $prefix = 'Modules\\Sirsoft\\Jobfit\\';

            if (! str_starts_with($class, $prefix)) {
                return;
            }

            $file = $moduleBasePath.'/src/'.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';

            if (is_file($file)) {
                require_once $file;
            }
        });
    }
}