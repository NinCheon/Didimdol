<?php

namespace Modules\Sirsoft\Jobfit\Tests\Unit\Services;

use Carbon\CarbonImmutable;
use Modules\Sirsoft\Jobfit\Support\SiteDate;
use Modules\Sirsoft\Jobfit\Tests\ModuleTestCase;

/**
 * 사이트 기준 「오늘」 — 서버 시계가 UTC 여도 한국 날짜로 D-day·접수 중을 판정한다
 *
 * 배경: 한국 11월 10일 새벽(UTC 11월 9일 17시)에 오늘을 11월 9일로 계산해 마감일·D-day 가 하루 밀렸다.
 */
class SiteDateTest extends ModuleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.timezone' => 'UTC', 'app.default_user_timezone' => 'Asia/Seoul']);
    }

    public function test_한국_자정이_지나면_UTC_로는_전날이어도_오늘은_한국_날짜다(): void
    {
        $today = SiteDate::today(CarbonImmutable::parse('2026-11-09 17:17:00', 'UTC'));

        $this->assertSame('2026-11-10', $today->toDateString());
        // DB date 컬럼과 같은 기준(app.timezone 자정)이라 날짜 차이가 정수다
        $this->assertSame('UTC', $today->getTimezone()->getName());
        $this->assertSame('00:00:00', $today->format('H:i:s'));
        $this->assertSame(-1, (int) $today->diffInDays(CarbonImmutable::parse('2026-11-09', 'UTC'), false));
        $this->assertSame(0, (int) $today->diffInDays(CarbonImmutable::parse('2026-11-10', 'UTC'), false));
        $this->assertSame(1, (int) $today->diffInDays(CarbonImmutable::parse('2026-11-11', 'UTC'), false));
    }

    public function test_한국_오전_9시_이후는_UTC_와_날짜가_같다(): void
    {
        $this->assertSame('2026-11-10', SiteDate::today(CarbonImmutable::parse('2026-11-10 00:30:00', 'UTC'))->toDateString());
    }

    public function test_시간대_설정이_잘못되면_서버_시간대를_쓴다(): void
    {
        config(['app.default_user_timezone' => 'Not/AZone']);

        $this->assertSame('UTC', SiteDate::timezone());
        $this->assertSame('2026-11-09', SiteDate::today(CarbonImmutable::parse('2026-11-09 17:17:00', 'UTC'))->toDateString());
    }
}
