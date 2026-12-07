<?php

namespace Modules\Sirsoft\Jobfit\Tests\Unit\Services\Internship;

use Modules\Sirsoft\Jobfit\Services\Internship\PageFetcher;
use Modules\Sirsoft\Jobfit\Services\Internship\RobotsPolicy;
use Modules\Sirsoft\Jobfit\Tests\ModuleTestCase;

/**
 * robots.txt 해석 — 수집을 금지한 사이트는 읽지 않는다
 */
class RobotsPolicyTest extends ModuleTestCase
{
    private function policy(): RobotsPolicy
    {
        return new RobotsPolicy(new PageFetcher);
    }

    public function test_전체_금지면_어떤_경로도_읽지_않는다(): void
    {
        $robots = $this->policy();
        // 화학연 형태: * 에 Disallow: / (특정 검색엔진만 허용)
        $rules = $robots->parse("User-agent: *\nDisallow: /\n\nUser-agent: Googlebot\nAllow: /\n");
        $this->assertFalse($robots->decide($rules, '/prog/jobOffer/kor/sub04_04_02_01/list.do'));
    }

    public function test_일부_경로만_금지하면_나머지는_읽는다(): void
    {
        $robots = $this->policy();
        $rules = $robots->parse("User-agent: GPTBot\nDisallow: /\n\nUser-agent: *\nDisallow: /sub040702\n");
        $this->assertTrue($robots->decide($rules, '/sub050302'));
        $this->assertFalse($robots->decide($rules, '/sub040702/view/id/1'));
    }

    public function test_우리_이름_그룹이_있으면_그것을_따르고_긴_규칙이_이긴다(): void
    {
        $robots = $this->policy();
        $rules = $robots->parse("User-agent: *\nAllow: /\n\nUser-agent: DidimdolInternshipCollector\nDisallow: /board\nAllow: /board/recruit\n");
        $this->assertFalse($robots->decide($rules, '/board/notice'));
        $this->assertTrue($robots->decide($rules, '/board/recruit?id=1'));
    }

    public function test_다른_로봇만_막은_robots_는_우리를_막지_않는다(): void
    {
        $robots = $this->policy();
        $rules = $robots->parse("User-agent: Googlebot\nDisallow: /\n");
        $this->assertTrue($robots->decide($rules, '/board.es'));
    }
}
