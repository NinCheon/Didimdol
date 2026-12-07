<?php

namespace Modules\Sirsoft\Jobfit\Tests\Unit\Services\Internship;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Mockery;
use Modules\Sirsoft\Jobfit\Enums\InternshipCategory;
use Modules\Sirsoft\Jobfit\Enums\InternshipStatus;
use Modules\Sirsoft\Jobfit\Http\Resources\InternshipResource;
use Modules\Sirsoft\Jobfit\Models\JobfitInternship;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitInternshipRepositoryInterface;
use App\Services\ModuleSettingsService;
use Modules\Sirsoft\Jobfit\Services\Internship\InternshipCollector;
use Modules\Sirsoft\Jobfit\Services\Internship\InternshipContentService;
use Modules\Sirsoft\Jobfit\Services\Internship\InternshipSummaryService;
use Modules\Sirsoft\Jobfit\Services\InternshipService;
use Modules\Sirsoft\Jobfit\Services\Internship\Summary\InternshipSummarizerInterface;
use Modules\Sirsoft\Jobfit\Services\Internship\Summary\InternshipSummary;
use Modules\Sirsoft\Jobfit\Services\Internship\Summary\InternshipSummaryException;
use Modules\Sirsoft\Jobfit\Tests\ModuleTestCase;

/**
 * 공고 내용 AI 정리 — 원문 묶기, 저장, 실패·거절 처리, 정규화, 상세 응답에 원문 글자 대신 정리를 싣기
 */
class InternshipSummaryServiceTest extends ModuleTestCase
{
    /** @var list<array<string, mixed>> */
    private array $saved = [];

    private ?string $sentDocument = null;

    private function service(callable|array $result, bool $available = true, ?Collection $needing = null): InternshipSummaryService
    {
        $repo = Mockery::mock(JobfitInternshipRepositoryInterface::class);
        $repo->shouldReceive('update')->andReturnUsing(function ($i, $values) {
            $this->saved[] = $values;

            return $i;
        });
        $repo->shouldReceive('findNeedingSummary')->andReturn($needing ?? new Collection);

        $summarizer = Mockery::mock(InternshipSummarizerInterface::class);
        $summarizer->shouldReceive('available')->andReturn($available);
        $summarizer->shouldReceive('model')->andReturn('claude-opus-5-5');
        $summarizer->shouldReceive('summarize')->andReturnUsing(function (string $doc) use ($result) {
            $this->sentDocument = $doc;

            return is_callable($result) ? $result() : $result;
        });

        return new InternshipSummaryService($repo, $summarizer);
    }

    private function internship(array $extra = []): JobfitInternship
    {
        $i = new JobfitInternship;
        $i->forceFill([
            'id' => 56, 'institute_code' => 'kirams', 'institute_name' => '한국원자력의학원', 'title' => '2026년 하반기 인턴연구원 공개채용',
            'category' => InternshipCategory::Research, 'status' => InternshipStatus::Published, 'targets' => [],
            'source_url' => 'https://www.kirams.re.kr/view?id=1', 'posted_on' => '2026-07-31',
            'content_text' => "작성일\n2026.07.31\nPDF.JS적용\n<div id=\"results\" class=\"hidden\"></div>",
            'attachments' => [
                ['name' => '(붙임1) 연수제안서 모음.pdf', 'url' => 'https://www.kirams.re.kr/down?id=1', 'ext' => '.pdf', 'status' => 'ok', 'text' => "【인턴연구원 연수제안서 : 방사선 측정 및 교정】\n모집인원 ∘1명"],
                ['name' => '(붙임2) 입사지원서 양식.hwp', 'url' => 'https://www.kirams.re.kr/down?id=2', 'ext' => '.hwp', 'status' => 'skipped_form', 'text' => ''],
                ['name' => '안내.hwp', 'url' => '', 'ext' => '.hwp', 'status' => 'failed', 'text' => ''],
            ],
            'content_read_at' => '2026-11-29 10:00:00', 'content_status' => 'ok',
        ] + $extra);

        return $i;
    }

    private function position(string $name, array $extra = []): array
    {
        return $extra + ['name' => $name, 'summary' => '', 'headcount' => '1명', 'department' => '', 'location' => '', 'period' => '', 'pay' => '',
            'duties' => [], 'requirements' => [], 'preferred' => [], 'majors' => [], 'notes' => []];
    }

    private function raw(array $extra = []): array
    {
        return $extra + [
            'overview' => '한국원자력연구원이 <b>인턴연구원</b>을 뽑아요.',
            'groups' => [
                ['name' => '본원(대전)', 'location' => '대전 유성구', 'summary' => '18개 분야 19명', 'positions' => [
                    $this->position('방사선 측정 및 교정', ['summary' => '방사선 측정기 교정', 'period' => '2026. 10. 1. ~ 2027. 6. 30.',
                        'duties' => ['방사선 안전관리 장비 교정 기술 획득', ''], 'requirements' => ['학사'], 'preferred' => ['없음', '해당 없음.'], 'majors' => ['방사선학', '원자력공학']]),
                    $this->position(''),
                ]],
                ['name' => '정읍 분원', 'location' => '전북 정읍시', 'summary' => '', 'positions' => [$this->position('방사선 육종', ['duties' => ['돌연변이 육종 실험 보조']])]],
                ['name' => '빈 묶음', 'location' => '', 'summary' => '', 'positions' => []],
            ],
            'highlights' => [['label' => '모집 인원', 'value' => '총 21명'], ['label' => '학력', 'value' => '학사']],
            'education' => '학사 학위 소지자 또는 졸업예정자',
            'apply_start' => '2026-08-01',
            'apply_end' => '2026-08-14',
            'apply_end_text' => '2026. 8. 14.(금) 18:00까지',
            'eligibility' => ['학사 학위 소지자 또는 졸업 예정자'],
            'preferred' => [],
            'conditions' => [['label' => '신분', 'value' => '인턴연구원'], ['label' => '보수', 'value' => '']],
            'benefits' => [],
            'schedule' => [['label' => '접수 기간', 'value' => '2026. 8. 1. ~ 8. 14.']],
            'process' => ['서류전형', '면접전형'],
            'documents' => ['입사지원서'],
            'how_to_apply' => ['온라인 채용 사이트로 접수'],
            'contact' => ['인재경영팀 02-000-0000'],
            'notes' => [],
        ];
    }

    public function test_원문을_묶어_보내고_정리를_저장한다(): void
    {
        $outcome = $this->service($this->raw())->summarize($this->internship());

        $this->assertSame('ok', $outcome);
        $this->assertStringContainsString('기관: 한국원자력의학원', $this->sentDocument);
        $this->assertStringContainsString('<attachment name="(붙임1) 연수제안서 모음.pdf">', $this->sentDocument);
        $this->assertStringContainsString('방사선 측정 및 교정', $this->sentDocument);
        // 제출 양식은 이름만, 읽지 못한 파일은 그 사실만
        $this->assertStringContainsString('<attachment name="(붙임2) 입사지원서 양식.hwp">(제출 양식 — 내용 생략)</attachment>', $this->sentDocument);
        $this->assertStringContainsString('<attachment name="안내.hwp">(글자를 읽지 못한 파일)</attachment>', $this->sentDocument);

        $saved = $this->saved[0];
        $this->assertSame('ok', $saved['content_summary_status']);
        $this->assertSame('claude-opus-5-5', $saved['content_summary_model']);
        $this->assertInstanceOf(CarbonImmutable::class, $saved['content_summary_at']);
        $summary = $saved['content_summary'];
        $this->assertSame('한국원자력연구원이 인턴연구원을 뽑아요.', $summary['overview']);
        // 본원·분원 묶음 — 빈 분야와 빈 묶음은 버린다
        $this->assertSame(['본원(대전)', '정읍 분원'], array_column($summary['groups'], 'name'));
        $this->assertSame(2, $summary['position_count']);
        $first = $summary['groups'][0]['positions'][0];
        $this->assertSame('방사선 측정기 교정', $first['summary']);
        $this->assertSame(['방사선 안전관리 장비 교정 기술 획득'], $first['duties']);
        // '없음' 같은 자리 채움은 빈 항목으로 본다
        $this->assertSame([], $first['preferred']);
        $this->assertSame([['label' => '신분', 'value' => '인턴연구원']], $summary['conditions']);
        $this->assertSame([['label' => '모집 인원', 'value' => '총 21명'], ['label' => '학력', 'value' => '학사']], $summary['highlights']);
        $this->assertSame(['2026-08-01', '2026-08-14', '2026. 8. 14.(금) 18:00까지'], [$summary['apply_start'], $summary['apply_end'], $summary['apply_end_text']]);
    }

    public function test_거절은_refused_통신_실패는_failed_로_남긴다(): void
    {
        $this->assertSame('refused', $this->service(fn () => throw new InternshipSummaryException('refused'))->summarize($this->internship()));
        $this->assertSame('failed', $this->service(fn () => throw new InternshipSummaryException('busy'))->summarize($this->internship()));

        $this->assertSame('refused', $this->saved[0]['content_summary_status']);
        $this->assertSame('failed', $this->saved[1]['content_summary_status']);
        $this->assertArrayNotHasKey('content_summary', $this->saved[0]);
    }

    public function test_정리할_내용이_없으면_empty(): void
    {
        $empty = array_map(fn ($v) => is_array($v) ? [] : '', $this->raw());
        $empty['groups'] = [];
        $this->assertSame('empty', $this->service($empty)->summarize($this->internship()));
        $this->assertNull($this->saved[0]['content_summary']);
        $this->assertSame('empty', $this->saved[0]['content_summary_status']);
    }

    public function test_API_키가_없으면_아무것도_보내지_않는다(): void
    {
        $stats = $this->service($this->raw(), false, new Collection([$this->internship()]))->summarizeMissing(10);
        $this->assertSame(['summarized' => 0, 'failed' => 0, 'skipped' => 0], $stats);
        $this->assertNull($this->sentDocument);
    }

    public function test_밀린_공고를_정리하고_건수를_센다(): void
    {
        $stats = $this->service($this->raw(), true, new Collection([$this->internship(), $this->internship(['id' => 57])]))->summarizeMissing(10);
        $this->assertSame(['summarized' => 2, 'failed' => 0, 'skipped' => 0], $stats);
    }

    public function test_스키마는_모든_칸을_필수로_하고_추가_칸을_막는다(): void
    {
        $schema = InternshipSummary::schema();
        $this->assertFalse($schema['additionalProperties']);
        $this->assertSame(array_keys($schema['properties']), $schema['required']);
        $group = $schema['properties']['groups']['items'];
        $this->assertSame(array_keys($group['properties']), $group['required']);
        $position = $group['properties']['positions']['items'];
        $this->assertSame(array_keys($position['properties']), $position['required']);
        $this->assertFalse($position['additionalProperties']);
    }

    public function test_상세_응답은_원문_글자_대신_정리와_첨부_링크만_싣는다(): void
    {
        $summary = InternshipSummary::normalize($this->raw());
        $internship = $this->internship(['content_summary' => $summary, 'content_summary_status' => 'ok', 'content_summary_at' => '2026-11-30 01:00:00']);
        $content = (new InternshipResource($internship))->toArray(Request::create('/'))['content'];

        $this->assertSame($summary, $content['summary']);
        $this->assertArrayNotHasKey('body', $content);
        $this->assertSame(['name', 'url', 'ext', 'status'], array_keys($content['attachments'][0]));
        $this->assertStringNotContainsString('<div', json_encode($content, JSON_UNESCAPED_UNICODE));

        // 정리가 실패했거나 아직 없으면 summary 는 null (화면은 원문 링크로 안내)
        $failed = $this->internship(['content_summary' => $summary, 'content_summary_status' => 'failed']);
        $this->assertNull((new InternshipResource($failed))->toArray(Request::create('/'))['content']['summary']);
    }

    public function test_관리자_화면의_수집_요청은_AI_정리를_하지_않고_매일_수집_명령만_한다(): void
    {
        $collector = Mockery::mock(InternshipCollector::class);
        $collector->shouldReceive('collect')->andReturn(['boards' => 1]);
        $contents = Mockery::mock(InternshipContentService::class);
        $contents->shouldReceive('readMissing')->andReturn(['read' => 0, 'failed' => 0, 'published' => 0, 'hidden' => 0]);
        $settings = Mockery::mock(ModuleSettingsService::class);
        $settings->shouldReceive('get')->andReturn([]);
        $summaries = Mockery::mock(InternshipSummaryService::class);
        $summaries->shouldReceive('summarizeMissing')->once()->andReturn(['summarized' => 3, 'failed' => 1, 'skipped' => 0]);
        $service = new InternshipService(Mockery::mock(JobfitInternshipRepositoryInterface::class), $collector, $settings, $contents, $summaries);

        $web = $service->collect();
        $this->assertSame([0, 0], [$web['summarized'], $web['summary_failed']]);

        $daily = $service->collect(summarize: true);
        $this->assertSame([3, 1], [$daily['summarized'], $daily['summary_failed']]);
    }

    public function test_수집기가_못_찾은_마감일은_AI_가_읽은_접수_기간으로_채운다(): void
    {
        $this->service($this->raw())->summarize($this->internship(['apply_end_on' => null, 'deadline_origin' => null]));
        $this->assertSame(['2026-08-01', '2026-08-14', 'ai'], [$this->saved[0]['apply_start_on'], $this->saved[0]['apply_end_on'], $this->saved[0]['deadline_origin']]);
    }

    public function test_이미_있는_마감일과_관리자_마감일과_엉뚱한_날짜는_건드리지_않는다(): void
    {
        $this->service($this->raw())->summarize($this->internship(['apply_end_on' => '2026-08-10', 'deadline_origin' => 'page']));
        $this->service($this->raw())->summarize($this->internship(['apply_end_on' => null, 'deadline_origin' => 'manual']));
        // 게시일(2026-07-31)과 2년 넘게 떨어진 날짜
        $this->service($this->raw(['apply_end' => '2031-01-01']))->summarize($this->internship(['apply_end_on' => null]));
        // 날짜가 아닌 값
        $this->service($this->raw(['apply_end' => '2026-02-30']))->summarize($this->internship(['apply_end_on' => null]));
        foreach ($this->saved as $values) {
            $this->assertArrayNotHasKey('apply_end_on', $values);
        }
    }

    public function test_예전_형태로_저장된_정리도_묶음_하나로_내보낸다(): void
    {
        $old = ['overview' => '예전 정리', 'positions' => [$this->position('기계 설계')], 'eligibility' => ['학사']];
        $summary = InternshipSummary::normalize($old);
        $this->assertCount(1, $summary['groups']);
        $this->assertSame('', $summary['groups'][0]['name']);
        $this->assertSame('기계 설계', $summary['groups'][0]['positions'][0]['name']);
        $this->assertSame(['', '', []], [$summary['apply_end'], $summary['education'], $summary['highlights']]);
        // 다시 정규화해도 같다 (상세 응답은 저장된 정리를 한 번 더 정규화한다)
        $this->assertSame($summary, InternshipSummary::normalize($summary));
    }
}
