<?php

namespace Modules\Sirsoft\Jobfit\Services\Internship;

/**
 * 공고 본문에서 학사 이하(고졸·전문학사·학사, 재학·졸업예정 포함)가 지원할 수 있는지 판정한다.
 *
 * - 학력 무관·고졸·전문학사·학사·대졸·재학생·졸업예정자 같은 표현이 있으면 지원 가능(true)
 *   (여러 직무를 함께 뽑는 공고는 한 직무라도 학사 이하를 받으면 올린다)
 * - 그런 표현 없이 석사·박사 학위 요건만 있으면 지원 불가(false)
 * - 둘 다 없으면 판정 불가(null) — 수집기는 관리자 확인 대기로 둔다
 *
 * 「학사」 단독은 「학사일정·학사관리」 같은 행정 용어와 겹쳐 쓰지 않고, 학위·학력 문맥만 본다.
 *
 * 기관 게시판 본문에는 사이트 메뉴(「UST 석·박사과정」「학생모집」)와 이전·다음 글 제목(「박사후연구원 합격자 안내」)이
 * 함께 딸려 온다. 그래서 대학원 쪽은 「박사학위 소지자」 처럼 요건으로 쓰인 표현만 보고, 「재학생」 같은 메뉴에도
 * 흔한 낱말은 학사 이하 근거로 쓰지 않는다. 실제 요건이 첨부(HWP·PDF)에만 있는 공고는 판정 불가(null)가 된다.
 */
class EducationEligibility
{
    private const ALLOWS = '/학력(제한)?(무관|불문|제한없음|제한이없|에관계없|미제한)|학력및?전공(무관|불문)|고등학교졸업|고졸|전문학사|전문대(학)?졸업|학사(학위)?(이상|이하|소지|취득|졸업)|학사학위|대학(교)?졸업(예정)?자|대학(교)?졸업(자|예정)|대졸|4년제대학|학부(재학|졸업)|\d학년이상재학|대학(교)?(에)?재학|졸업예정자/u';

    private const GRADUATE_ONLY = '/(석사|박사)(학위)?(이상)?(소지|취득)(자|예정자)|(석사|박사)학위(이상)?(소지|취득|보유)/u';

    /**
     * @param  string  $text  공고 본문 (평문)
     * @return bool|null 지원 가능 true · 대학원 학위만 받음 false · 판정 불가 null
     */
    public function allowsBachelorOrBelow(string $text): ?bool
    {
        $text = preg_replace('/\s+/u', '', $text) ?? '';
        if ($text === '') {
            return null;
        }
        if (preg_match(self::ALLOWS, $text)) {
            return true;
        }
        if (preg_match(self::GRADUATE_ONLY, $text)) {
            return false;
        }

        return null;
    }
}
