<?php

namespace Modules\Sirsoft\Jobfit\Tests\Unit\Services\Internship;

use Modules\Sirsoft\Jobfit\Services\Internship\EducationEligibility;
use Modules\Sirsoft\Jobfit\Tests\ModuleTestCase;

/**
 * 공고 본문의 학력 요건 — 학사 이하(고졸·전문학사·학사·재학·졸업예정)가 지원할 수 있는지
 */
class EducationEligibilityTest extends ModuleTestCase
{
    public function test_학사_이하를_받는_표현이_있으면_지원_가능(): void
    {
        $e = new EducationEligibility;
        foreach ([
            '응시자격: 학력 제한 없음',
            '지원자격 - 학력 및 전공 무관',
            '고등학교 졸업 이상의 학력을 가진 자',
            '전문학사 이상 학위 소지자',
            '학사 학위 이상 소지자 또는 2027년 2월 졸업예정자',
            '4년제 대학 졸업(예정)자',
            '대학교 3학년 이상 재학 중인 자',
        ] as $text) {
            $this->assertTrue($e->allowsBachelorOrBelow($text), $text);
        }
    }

    public function test_여러_직무_중_하나라도_학사를_받으면_올린다(): void
    {
        $text = "선임연구원: 박사학위 소지자\n기술원: 학사 이상 학위 소지자";
        $this->assertTrue((new EducationEligibility)->allowsBachelorOrBelow($text));
    }

    public function test_석사_박사만_받으면_지원_불가(): void
    {
        $e = new EducationEligibility;
        foreach (['박사학위 소지자 또는 취득예정자', '석사 학위 이상 소지자', '지원자격: 박사 학위 취득자'] as $text) {
            $this->assertFalse($e->allowsBachelorOrBelow($text), $text);
        }
    }

    public function test_학력_문맥이_없으면_판정하지_않는다(): void
    {
        $e = new EducationEligibility;
        // 「학사」 가 행정 용어(학사일정·학사관리)로만 나오면 학력 요건으로 보지 않는다
        $this->assertNull($e->allowsBachelorOrBelow('학사일정 관리 및 학사관리 업무를 담당합니다.'));
        $this->assertNull($e->allowsBachelorOrBelow(''));
        $this->assertNull($e->allowsBachelorOrBelow('자세한 내용은 첨부파일을 확인하세요.'));
    }

    public function test_사이트_메뉴와_이전_다음_글_제목은_학력_요건으로_보지_않는다(): void
    {
        // 기관 게시판 본문에 딸려 오는 메뉴·글 목록 — 실제 요건은 첨부에 있다
        $page = '채용공지 학생모집 KIST 스쿨, UST 학·연협동연구 석·박사과정 학·연 특화과정 재학생 현장실습 '
            .'다음글 2026년 제7차 직원 채용(연구직 및 박사후연구원) 최종 합격자 안내 자세한 내용은 첨부파일 참조';
        $this->assertNull((new EducationEligibility)->allowsBachelorOrBelow($page));
    }
}
