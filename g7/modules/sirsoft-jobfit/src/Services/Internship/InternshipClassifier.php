<?php

namespace Modules\Sirsoft\Jobfit\Services\Internship;

use Modules\Sirsoft\Jobfit\Enums\InternshipCategory;

/**
 * 채용공고 제목으로 학사 이하가 지원할 수 있을 법한 공고인지 판정하고 구분을 정한다.
 *
 * - 인턴·연수생·학생연구원 제목 → 연구·체험형·행정 인턴
 * - 그 밖의 채용·모집 제목 → 일반 채용(job). 제목만으로는 학력 요건을 알 수 없어, 수집기가 본문에서
 *   학사 이하 지원 가능 여부(EducationEligibility)를 확인한 뒤에만 올린다.
 *
 * 결과 발표·일정 변경 안내, 석박사 과정(학연협동), 박사후·석사후 연수직, 박사급 채용, 위원·강사·용역 같은
 * 채용이 아닌 모집은 제외한다. 잘못 들어온 공고는 관리자가 숨길 수 있다.
 */
class InternshipClassifier
{
    /** 인턴 공고로 볼 키워드 */
    private const INCLUDE = '/인턴|연수생|학생연구원/u';

    /** 일반 채용으로 볼 키워드 */
    private const JOB = '/채용|모집|선발/u';

    /** 일반 채용 중 학사 이하 대상이 아니거나 일자리 채용이 아닌 것 (인턴 판정에는 쓰지 않는다) */
    private const JOB_EXCLUDE = '/박사|석사|교수|위원|강사|자문|용역|입찰|공모전|초빙|임원|원장|감사|이사장|명예|정년|퇴직|수강생|교육생|참가자|학생\s*모집|기자단|서포터즈|홍보대사|멘토|현황|공지|예고|결격|대학원|신입생|UST|선발\s*방식|지원\s*방법|창업|반환|절차\s*안내/u';

    /** 공고가 아니거나 학사 대상이 아닌 것 */
    private const EXCLUDE = '/문의처|\[공지\]|합격|결과|발표|연기|취소|변경\s*안내|일정\s*안내|면접|석박사|석·박사|학\s*[·‧.]?\s*연\s*협동|학연협동|박사후|석사후|post-?doc(?!.*인턴)/iu';

    /**
     * 제목을 판정합니다.
     *
     * @param  string  $title  공고 제목
     * @return InternshipCategory|null 인턴·일반 채용이면 구분, 아니면 null
     */
    public function classify(string $title): ?InternshipCategory
    {
        if (preg_match(self::EXCLUDE, $title)) {
            return null;
        }
        if (! preg_match(self::INCLUDE, $title)) {
            return preg_match(self::JOB, $title) && ! preg_match(self::JOB_EXCLUDE, $title) ? InternshipCategory::Job : null;
        }

        if (preg_match('/행정|인턴행정원/u', $title)) {
            return InternshipCategory::Admin;
        }

        // 제목에 기관명(「…연구원」·「…연구소」)이 들어가므로 「연구」 한 단어로 판정하지 않는다
        if (preg_match('/인턴\s*연구원|연구\s*인턴|연수생|학생연구원/u', $title)) {
            return InternshipCategory::Research;
        }

        return InternshipCategory::Experience;
    }
}
