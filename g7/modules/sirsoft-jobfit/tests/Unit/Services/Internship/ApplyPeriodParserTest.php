<?php

namespace Modules\Sirsoft\Jobfit\Tests\Unit\Services\Internship;

use Modules\Sirsoft\Jobfit\Services\Internship\ApplyPeriodParser;
use Modules\Sirsoft\Jobfit\Tests\ModuleTestCase;

/**
 * 기관마다 다른 접수 기간 표기를 해석한다
 */
class ApplyPeriodParserTest extends ModuleTestCase
{
    public function test_기관별_표기를_해석한다(): void
    {
        $parser = new ApplyPeriodParser;
        $cases = [
            '모집기간 2026. 6. 10.(수)~6. 24.(수) 채용사이트' => ['2026-06-10', '2026-06-24'],
            '접수기간 : 2026 년 5 월 12 일 ( 화 ) ~ 5 월 26 일 ( 화 ) 15:00 까지' => ['2026-05-12', '2026-05-26'],
            '원서접수기간: 2026. 2. 26.(목) ~ 2026. 3. 13.(금), 14:00' => ['2026-02-26', '2026-03-13'],
            '접수기간 : 2026-12-20 ~ 2027-01-05' => ['2026-12-20', '2027-01-05'],
            '접수기간 : 2026. 12. 28. ~ 1. 8.' => ['2026-12-28', '2027-01-08'],
        ];
        foreach ($cases as $text => [$start, $end]) {
            $period = $parser->parse($text);
            $this->assertNotNull($period, $text);
            $this->assertSame($start, $period['start']->toDateString(), $text);
            $this->assertSame($end, $period['end']->toDateString(), $text);
        }
    }

    public function test_본문은_표지어_뒤의_기간만_인정하고_제목은_표지어_없이_읽는다(): void
    {
        $parser = new ApplyPeriodParser;
        $this->assertNull($parser->parse('게시일 2026-11-05 ~ 2026-11-20 조회수'));
        $period = $parser->parse('2026년도 하반기 자체인턴 채용(2026. 6. 10.~2026. 6. 24.)', requireLabel: false);
        $this->assertSame('2026-06-24', $period['end']->toDateString());
    }

    public function test_120일을_넘는_기간은_접수_기간으로_보지_않는다(): void
    {
        // 「상시 인재풀 등록 2026-04-17 ~ 2027-12-31」 같은 안내 글
        $this->assertNull((new ApplyPeriodParser)->parse('2026-04-17 ~ 2027-12-31', requireLabel: false));
    }
}
