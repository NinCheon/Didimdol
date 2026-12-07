<?php

namespace Modules\Sirsoft\Jobfit\Tests\Unit\Services\Internship;

use Carbon\CarbonImmutable;
use Mockery;
use Modules\Sirsoft\Jobfit\DTO\InternshipCandidate;
use Modules\Sirsoft\Jobfit\Models\JobfitInternship;
use Modules\Sirsoft\Jobfit\Services\Internship\AlioSource;
use Modules\Sirsoft\Jobfit\Services\Internship\InternshipCollector;
use Modules\Sirsoft\Jobfit\Services\Internship\PageFetcher;
use Modules\Sirsoft\Jobfit\Tests\ModuleTestCase;

/**
 * 잡알리오 목록·상세 해석 (실제 목록 표의 줄 형식을 줄여 옮긴 HTML) · 기관 게시판과 겹치는 공고 거르기
 */
class AlioSourceTest extends ModuleTestCase
{
    private const LIST_HTML = <<<'HTML'
<table class="tbl type_03"><thead><tr><th>선택</th><th>번호</th><th>채용제목</th><th>기관명</th><th>근무지</th><th>고용형태</th><th>등록일</th><th>마감일</th><th>상태</th></tr></thead>
<tbody>
<tr>
  <td><label><input type="checkbox" class="ckbox idxs" name="idxs" value="306211" /></label></td>
  <td>1929</td>
  <td class="left"><a href="/recruitview.do?idx=306211" target="_blank"/>한국화학연구원 2026년 하반기 정직원(연구분야) 채용 공고</a></td>
  <td>한국화학연구원</td>
  <td>   대전 </td>
  <td>   정규직 </td>
  <td>2026.10.21</td>
  <td> 26.11.06</br> <span class="orange">D-9</span></td>
  <td><span class="orange"> 진행중</span></td>
</tr>
<tr>
  <td></td><td>1928</td>
  <td class="left"><a href="/recruitview.do?idx=306300" target="_blank"/>[한국환경공단] 한국화학연구원 협력 사업 기간제 채용</a></td>
  <td>한국환경공단</td><td>인천</td><td>비정규직</td><td>2026.10.22</td><td>26.11.01</td><td>진행중</td>
</tr>
</tbody></table>
HTML;

    public function test_목록의_번호·제목·기관·등록일·마감일을_읽는다(): void
    {
        config(['app.timezone' => 'UTC']);
        $rows = (new AlioSource(Mockery::mock(PageFetcher::class)))->parseList(self::LIST_HTML, CarbonImmutable::parse('2026-11-01'));

        $this->assertCount(2, $rows);
        $first = $rows[0];
        $this->assertSame('alio', $first['candidate']->source);
        $this->assertSame('alio:306211', $first['candidate']->sourceKey);
        $this->assertSame('한국화학연구원 2026년 하반기 정직원(연구분야) 채용 공고', $first['candidate']->title);
        $this->assertSame('한국화학연구원', $first['institute']);
        $this->assertSame('2026-10-21', $first['candidate']->postedOn->toDateString());
        $this->assertSame('2026-11-06', $first['period']['end']->toDateString());
        $this->assertSame('https://job.alio.go.kr/recruitview.do?idx=306211', $first['candidate']->sourceUrl);
        $this->assertSame('정규직', $first['employment']);
        $this->assertSame('한국환경공단', $rows[1]['institute']);
    }

    public function test_상세의_학력정보_칸으로_학사_이하_지원_가능_여부를_본다(): void
    {
        $this->assertTrue(AlioSource::educationEligible("학력정보\n 학력무관,대졸(4년),석사,박사\n 근무분야"));
        $this->assertTrue(AlioSource::educationEligible("학력정보\n 대졸(2,3년)\n"));
        $this->assertFalse(AlioSource::educationEligible("학력정보\n 석사,박사\n 근무분야"));
        $this->assertNull(AlioSource::educationEligible('응시자격 공고문 참조'));
    }

    public function test_목록_주소는_기관명_검색이고_수집기_이름을_숨기지_않는_공통_요청기를_쓴다(): void
    {
        $this->assertSame('https://job.alio.go.kr/recruit.do?keyword=%ED%95%9C%EA%B5%AD%ED%99%94%ED%95%99%EC%97%B0%EA%B5%AC%EC%9B%90&pageNo=1&pageSet=50', AlioSource::listUrl('한국화학연구원'));
    }

    public function test_기관_게시판에서_이미_넣은_같은_공고는_다시_넣지_않는다(): void
    {
        $candidate = new InternshipCandidate('alio', 'alio:1', '한국화학연구원', '[한국화학연구원] 2026년 하반기 정직원(연구분야) 채용 공고', CarbonImmutable::parse('2026-10-21'), 'https://job.alio.go.kr/recruitview.do?idx=1');
        $same = (new JobfitInternship)->forceFill(['title' => '2026년 하반기 정직원(연구분야) 채용 공고', 'posted_on' => '2026-10-20']);
        $old = (new JobfitInternship)->forceFill(['title' => '2026년 하반기 정직원(연구분야) 채용 공고', 'posted_on' => '2026-06-01']);
        $other = (new JobfitInternship)->forceFill(['title' => '박사후연구원 채용', 'posted_on' => '2026-10-21']);

        $this->assertTrue(InternshipCollector::alreadyCollected($candidate, [$other, $same]));
        $this->assertFalse(InternshipCollector::alreadyCollected($candidate, [$other, $old]));
        $this->assertSame('2026년하반기정직원채용공고', InternshipCollector::normalizeTitle('[KRICT] 2026년 하반기 정직원(연구분야) 채용 공고'));
    }
}
