<?php

namespace Modules\Sirsoft\Jobfit\Tests\Unit\Services\Internship;

use Modules\Sirsoft\Jobfit\Services\Internship\TargetDetector;
use Modules\Sirsoft\Jobfit\Tests\ModuleTestCase;

/**
 * 공고 본문에서 지원 대상을 찾는다 — 확인되지 않으면 빈 배열
 */
class TargetDetectorTest extends ModuleTestCase
{
    public function test_본문의_지원_대상을_찾는다(): void
    {
        $detector = new TargetDetector;
        $this->assertSame(['enrolled', 'expected'], $detector->detect('국내 · 외 대학 ( 학부 ) 의 3 학년 이상 재학 중 ( 휴학생 , 2027 년 2 월 졸업예정자 포함 )'));
        $this->assertSame(['expected', 'graduate'], $detector->detect('학사학위 소지자 또는 2027년 2월 졸업예정자'));
        $this->assertSame([], $detector->detect('세부 자격은 첨부 공고문을 확인하시기 바랍니다.'));
    }
}
