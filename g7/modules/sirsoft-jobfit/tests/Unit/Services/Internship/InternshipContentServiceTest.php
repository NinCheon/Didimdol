<?php

namespace Modules\Sirsoft\Jobfit\Tests\Unit\Services\Internship;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Mockery;
use Modules\Sirsoft\Jobfit\Enums\InternshipCategory;
use Modules\Sirsoft\Jobfit\Enums\InternshipStatus;
use Modules\Sirsoft\Jobfit\Models\JobfitInternship;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitInternshipRepositoryInterface;
use Modules\Sirsoft\Jobfit\Services\Didimdol\DidimdolEngineClient;
use Modules\Sirsoft\Jobfit\Services\Didimdol\DidimdolEngineSettings;
use Modules\Sirsoft\Jobfit\Services\Internship\ApplyPeriodParser;
use Modules\Sirsoft\Jobfit\Services\Internship\EducationEligibility;
use Modules\Sirsoft\Jobfit\Services\Internship\InternshipContentService;
use Modules\Sirsoft\Jobfit\Services\Internship\TargetDetector;
use Modules\Sirsoft\Jobfit\Tests\ModuleTestCase;

/**
 * 공고 원문 읽기 — 본문·첨부 저장, 첨부 글자로 학력 요건·마감일·지원 대상 재판정, 관리자 결정 보존, 실패 처리
 */
class InternshipContentServiceTest extends ModuleTestCase
{
    private const ENGINE = 'http://engine.test';

    private ?array $saved = null;

    private function service(bool $configured = true): InternshipContentService
    {
        $repo = Mockery::mock(JobfitInternshipRepositoryInterface::class);
        $repo->shouldReceive('update')->andReturnUsing(function ($i, $values) {
            $this->saved = $values;

            return $i;
        });
        $settings = Mockery::mock(DidimdolEngineSettings::class);
        $settings->shouldReceive('configured')->andReturn($configured);
        $settings->shouldReceive('baseUrl')->andReturn(self::ENGINE);
        $settings->shouldReceive('apiKey')->andReturn('k');

        return new InternshipContentService($repo, new DidimdolEngineClient($settings), new ApplyPeriodParser, new TargetDetector, new EducationEligibility);
    }

    private function internship(InternshipStatus $status, InternshipCategory $category, array $extra = []): JobfitInternship
    {
        $i = new JobfitInternship;
        $i->forceFill([
            'id' => 5, 'institute_code' => 'etri', 'institute_name' => '한국전자통신연구원', 'title' => '계약직원 공개채용',
            'category' => $category, 'status' => $status, 'targets' => [], 'source_url' => 'https://www.etri.re.kr/view?id=1',
        ] + $extra);

        return $i;
    }

    private function engineResult(string $body, string $attachmentText): array
    {
        return ['url' => 'x', 'adapter' => 'generic', 'body' => $body, 'attachments' => [
            ['name' => '공고문.hwp', 'url' => 'https://www.etri.re.kr/down?id=1', 'ext' => '.hwp', 'status' => 'ok', 'chars' => 10, 'text' => $attachmentText],
            ['name' => '입사지원서 양식.hwp', 'url' => 'https://www.etri.re.kr/down?id=2', 'ext' => '.hwp', 'status' => 'skipped_form', 'chars' => 0, 'text' => ''],
        ]];
    }

    public function test_첨부에만_있는_학력_요건으로_확인_대기_일반_채용을_공개한다(): void
    {
        $outcome = $this->service()->apply(
            $this->internship(InternshipStatus::Pending, InternshipCategory::Job),
            $this->engineResult('자세한 내용은 첨부파일을 확인하세요.', "응시자격: 학사 이상 학위 소지자\n접수기간: 2026. 12. 1. ~ 2026. 12. 15."),
            true,
        );

        $this->assertSame('published', $outcome);
        $this->assertSame('published', $this->saved['status']);
        $this->assertSame('2026-12-15', $this->saved['apply_end_on']);
        $this->assertSame('page', $this->saved['deadline_origin']);
        $this->assertSame('ok', $this->saved['content_status']);
        $this->assertCount(2, $this->saved['attachments']);
        $this->assertStringContainsString('학사 이상', $this->saved['attachments'][0]['text']);
    }

    public function test_첨부_링크는_http_주소만_저장한다(): void
    {
        $result = $this->engineResult('', '학력 무관');
        $result['attachments'][1]['url'] = 'javascript:alert(1)';
        $this->service()->apply($this->internship(InternshipStatus::Published, InternshipCategory::Job), $result, true);
        $this->assertSame('https://www.etri.re.kr/down?id=1', $this->saved['attachments'][0]['url']);
        $this->assertSame('', $this->saved['attachments'][1]['url']);
    }

    public function test_석사_박사_요건만_있으면_숨기고_자동_공개가_꺼져_있으면_대기로_둔다(): void
    {
        $this->assertSame('hidden', $this->service()->apply(
            $this->internship(InternshipStatus::Pending, InternshipCategory::Job), $this->engineResult('', '박사학위 소지자'), true));

        $this->assertSame('kept', $this->service()->apply(
            $this->internship(InternshipStatus::Pending, InternshipCategory::Job), $this->engineResult('', '학력 무관'), false));
        $this->assertArrayNotHasKey('status', $this->saved);
    }

    public function test_이미_정해진_상태와_관리자_마감일은_바꾸지_않는다(): void
    {
        $outcome = $this->service()->apply(
            $this->internship(InternshipStatus::Published, InternshipCategory::Job, ['deadline_origin' => 'manual', 'apply_end_on' => null]),
            $this->engineResult('', "박사학위 소지자\n접수기간: 2026. 12. 1. ~ 2026. 12. 15."),
            true,
        );

        $this->assertSame('kept', $outcome);
        $this->assertArrayNotHasKey('status', $this->saved);
        $this->assertArrayNotHasKey('apply_end_on', $this->saved);
    }

    public function test_원문을_엔진에_읽게_하고_실패하면_다시_시도하지_않게_표시한다(): void
    {
        Http::fake([self::ENGINE.'/v1/postings/read' => Http::response(['detail' => 'robots'], 403)]);

        $this->assertSame('failed', $this->service()->read($this->internship(InternshipStatus::Pending, InternshipCategory::Job), true));
        $this->assertSame('robots', $this->saved['content_status']);
        $this->assertInstanceOf(CarbonImmutable::class, $this->saved['content_read_at']);
        Http::assertSent(fn (Request $r) => $r['url'] === 'https://www.etri.re.kr/view?id=1' && $r['institute'] === 'etri');
    }

    public function test_엔진_연결_설정이_없으면_아무것도_읽지_않는다(): void
    {
        Http::fake();
        $stats = $this->service(false)->readMissing(10, true);
        $this->assertSame(['read' => 0, 'failed' => 0, 'published' => 0, 'hidden' => 0], $stats);
        Http::assertNothingSent();
    }
}
