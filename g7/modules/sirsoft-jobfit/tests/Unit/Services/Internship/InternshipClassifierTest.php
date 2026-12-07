<?php

namespace Modules\Sirsoft\Jobfit\Tests\Unit\Services\Internship;

use Modules\Sirsoft\Jobfit\Enums\InternshipCategory;
use Modules\Sirsoft\Jobfit\Services\Internship\InternshipClassifier;
use Modules\Sirsoft\Jobfit\Tests\ModuleTestCase;

/**
 * 제목으로 학부생·학사 대상 인턴 공고를 고르는 분류기
 */
class InternshipClassifierTest extends ModuleTestCase
{
    public function test_인턴_공고를_구분별로_고른다(): void
    {
        $classifier = new InternshipClassifier;
        $cases = [
            '2026-3차 인턴연구원 채용 공고' => InternshipCategory::Research,
            '[한국전자통신연구원] 2027년 동계 연구연수생(청년인턴) 공개채용 공고' => InternshipCategory::Research,
            '2027년(1회) 연수직(학생연구원, 인턴) 채용 공고' => InternshipCategory::Research,
            '2026년 5월 연수직(Post-Doc. 및 연구인턴) 공개채용 공고' => InternshipCategory::Research,
            'KIST 2026-6차 행정인턴 공개채용' => InternshipCategory::Admin,
            '2026년 1차 장애인 인턴행정원 제한경쟁 선발 공고' => InternshipCategory::Admin,
            '2026년 하반기 청년인턴 공개채용' => InternshipCategory::Experience,
            '2026년 제1차 체험형 인턴 채용 공고' => InternshipCategory::Experience,
        ];
        foreach ($cases as $title => $expected) {
            $this->assertSame($expected, $classifier->classify($title), $title);
        }
    }

    public function test_제목의_기관명_연구원은_연구_인턴_판정에_쓰지_않는다(): void
    {
        // 「한국지질자원연구원」 의 「연구」 때문에 체험형 인턴이 연구 인턴이 되던 결함
        $this->assertSame(
            InternshipCategory::Experience,
            (new InternshipClassifier)->classify('한국지질자원연구원 2026년 제2차 인턴[체험형] 공개채용')
        );
    }

    public function test_공고가_아니거나_학사_대상이_아니면_고르지_않는다(): void
    {
        $classifier = new InternshipClassifier;
        foreach ([
            '2026년 제3차 정규직 채용 서류전형 합격자 발표',
            '2026년 하반기 인턴 채용 최종 결과 안내',
            '2027학년도 전기 학·연 협동 석·박사학위과정생 모집공고',
            '2026년 3차 박사후연구원 채용 공고',
            '[공지] 학생모집(학연생, 연수생, 특화과정, UST) 관련 문의처 안내',
            '2026년 제2차 박사급 연구직 채용 공고',
            '2027학년도 UST 석사과정 신입생 모집',
            '연구윤리 자문위원 모집 공고',
            '청사 청소 용역 입찰 공고',
            '2026 과학기술 대학생 기자단 모집',
            '2026년 3분기 친인척 채용인원 현황(연수직)',
            '2026년도 하반기 정규직 채용제도 및 규모 사전 예고',
            '2027년 상반기(1학기) 연합대학원생(UST-KAERI 스쿨) 신입생 모집 공고',
            '[공지사항] 한국식품연구원 채용 결격사유 공지',
            'KIST 연수직 선발방식(공개채용·추천선발) 및 지원방법 안내',
            '★ 한국한의학연구원 채용서류 반환청구 절차 안내 ★',
        ] as $title) {
            $this->assertNull($classifier->classify($title), $title);
        }
    }

    public function test_인턴이_아닌_채용은_일반_채용으로_고르고_학력_확인을_요구한다(): void
    {
        $classifier = new InternshipClassifier;
        foreach ([
            '[한국전자통신연구원] 2027년 1차 위촉연구원 공개채용 공고',
            '2026년 제3차 기술직(기능직) 직원 채용 공고',
            '2026년 하반기 행정원 공개채용',
            '연구지원직 계약직 모집 공고',
        ] as $title) {
            $category = $classifier->classify($title);
            $this->assertSame(InternshipCategory::Job, $category, $title);
            $this->assertTrue($category->needsEducationCheck());
        }
        $this->assertFalse(InternshipCategory::Research->needsEducationCheck());
    }
}
