<?php

namespace Modules\Sirsoft\Jobfit\Tests\Unit\Services\Internship;

use Carbon\CarbonImmutable;
use Modules\Sirsoft\Jobfit\Services\Internship\ApplyPeriodParser;
use Modules\Sirsoft\Jobfit\Services\Internship\InstituteBoards;
use Modules\Sirsoft\Jobfit\Services\Internship\InstituteBoardSource;
use Modules\Sirsoft\Jobfit\Services\Internship\PageFetcher;
use Modules\Sirsoft\Jobfit\Tests\ModuleTestCase;

/**
 * 기관 채용 게시판 목록 해석 — 표(tr)·목록(ul)·줄 전체 onclick 구조와 날짜·기간
 */
class InstituteBoardSourceTest extends ModuleTestCase
{
    private function source(): InstituteBoardSource
    {
        return new InstituteBoardSource(new PageFetcher, new ApplyPeriodParser);
    }

    private function today(): CarbonImmutable
    {
        return CarbonImmutable::create(2026, 11, 8);
    }

    public function test_표_게시판의_목록_줄에서_접수_기간을_읽는다(): void
    {
        $html = '<table><tbody><tr><td>85</td><td>연수직</td>'
            .'<td><a href="../sub03/sub03_01_01_view.jsp?b_idx=35443&amp;page=1">2026-3차 인턴연구원 채용 공고</a></td>'
            .'<td> 2026-10-08~2026-10-23</td></tr></tbody></table>';
        $rows = $this->source()->parse('kribb', InstituteBoards::BOARDS['kribb'][0], $html, $this->today());

        $this->assertCount(1, $rows);
        $this->assertSame('kribb:35443', $rows[0]['candidate']->sourceKey);
        $this->assertSame('한국생명공학연구원', $rows[0]['candidate']->instituteName);
        $this->assertSame('https://www.kribb.re.kr/kor/sub03/sub03_01_01_view.jsp?b_idx=35443', $rows[0]['candidate']->sourceUrl);
        $this->assertSame('2026-10-08', $rows[0]['candidate']->postedOn->toDateString());
        $this->assertSame('2026-10-23', $rows[0]['period']['end']->toDateString());
    }

    public function test_제목_칸의_모바일용_날짜가_아니라_줄_전체를_본다(): void
    {
        // 과학기술연: 제목 칸 안에 게시일만 있고, 마감일은 같은 줄의 다른 칸에 있다
        $html = '<table><tbody><tr><td>905</td><td><div><a href="?mode=view&amp;articleNo=18542">KIST 2026-6차 행정인턴 공개채용</a>'
            .'<div class="b-etc-box"><span>26.11.02</span></div></div></td><td>인사경영팀</td><td>26.11.02</td><td>26.11.16</td></tr></tbody></table>';
        $rows = $this->source()->parse('kist', InstituteBoards::BOARDS['kist'][0], $html, $this->today());

        $this->assertSame('2026-11-02', $rows[0]['period']['start']->toDateString());
        $this->assertSame('2026-11-16', $rows[0]['period']['end']->toDateString());
    }

    public function test_ul_로_만든_줄과_onclick_링크를_읽는다(): void
    {
        $html = '<div id="listView"><ul class="notice"><li>7</li><li class="title">'
            .'<a href="/announcementRecruitWeb/getAnnouncementRecruitView.es" onclick="egov_recruit_detail(this.href, \'3351\', \'7\'); return false;">2027년(1회) 연수직(학생연구원, 인턴) 채용 공고</a></li>'
            .'<li>2026/11/06 ~ 2026/11/16</li></ul></div>';
        $rows = $this->source()->parse('kict', InstituteBoards::BOARDS['kict'][0], $html, $this->today());

        $this->assertSame('kict:3351', $rows[0]['candidate']->sourceKey);
        $this->assertStringEndsWith('id=3351', $rows[0]['candidate']->sourceUrl);
        $this->assertSame('2026-11-16', $rows[0]['period']['end']->toDateString());
    }

    public function test_줄_전체에_걸린_onclick_에서_공고와_제목_칸을_찾는다(): void
    {
        $html = '<table><tbody><tr onclick="location.href=\'/web/board/13/35422\'"><td>727</td>'
            .'<td class="tit_td">2027년 상반기 학생연구원 모집 공고</td><td>담당자</td><td>2026-09-30</td><td>2262</td></tr></tbody></table>';
        $rows = $this->source()->parse('kfri', InstituteBoards::BOARDS['kfri'][0], $html, $this->today());

        $this->assertSame('2027년 상반기 학생연구원 모집 공고', $rows[0]['candidate']->title);
        $this->assertSame('2026-09-30', $rows[0]['candidate']->postedOn->toDateString());
    }

    public function test_EUC_KR_선언이_남은_UTF8_본문도_글자가_깨지지_않는다(): void
    {
        $html = '<html><head><meta http-equiv="Content-Type" content="text/html; charset=euc-kr"></head><body><table><tbody><tr>'
            .'<td><a href="sub03_01_01_view.jsp?b_idx=1">2026-1차 인턴연구원 채용 공고</a></td><td>2026-02-23~2026-03-09</td></tr></tbody></table></body></html>';
        $rows = $this->source()->parse('kribb', InstituteBoards::BOARDS['kribb'][0], $html, $this->today());

        $this->assertSame('2026-1차 인턴연구원 채용 공고', $rows[0]['candidate']->title);
    }

    public function test_날짜가_없는_줄은_dated_가_거짓이고_미래_날짜_하나는_마감일이다(): void
    {
        $source = $this->source();
        $rows = $source->parse('kitech', InstituteBoards::BOARDS['kitech'][0],
            '<div class="list-row"><div class="no">50</div><div class="title"><a href="https://recruit.kitech.re.kr/announcement/detail/129">2026년 제36차 직원(체험형인턴) 공개채용</a></div></div>',
            $this->today());
        $this->assertFalse($rows[0]['dated']);
        $this->assertSame('2026-11-08', $rows[0]['candidate']->postedOn->toDateString());

        [$posted, $period] = $source->datesFrom('2026년도 제6회 육아휴직 대체인력 채용 진행중 인재경영실 2026-12-18', $this->today());
        $this->assertNull($period['start']);
        $this->assertSame('2026-12-18', $period['end']->toDateString());
        $this->assertSame('2026-11-08', $posted->toDateString());
    }
}
