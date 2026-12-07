<?php

namespace Modules\Sirsoft\Jobfit\Tests\Unit\Services\Trend;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Mockery;
use Modules\Sirsoft\Jobfit\Models\JobfitInternship;
use Modules\Sirsoft\Jobfit\Models\JobfitTrendReport;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitInternshipRepositoryInterface;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitTrendReportRepositoryInterface;
use Modules\Sirsoft\Jobfit\Services\Trend\TrendAdvisorException;
use Modules\Sirsoft\Jobfit\Services\Trend\TrendAdvisorInterface;
use Modules\Sirsoft\Jobfit\Services\Trend\TrendStatsBuilder;
use Modules\Sirsoft\Jobfit\Services\TrendService;
use Modules\Sirsoft\Jobfit\Tests\ModuleTestCase;

/**
 * 하루 한 번 트렌드 분석 — 집계 + AI 문장, AI 가 실패하면 집계만
 */
class TrendServiceTest extends ModuleTestCase
{
    private function rows(): Collection
    {
        $p = new JobfitInternship;
        $p->forceFill(['id' => 1, 'source' => 'institute', 'institute_code' => 'etri', 'institute_name' => '한국전자통신연구원', 'title' => '연구 인턴', 'category' => 'research',
            'fields' => ['ai'], 'posted_on' => '2026-12-05', 'apply_end_on' => '2026-12-15', 'status' => 'published',
            'content_summary' => ['groups' => [['positions' => [['name' => 'AI', 'requirements' => ['Python 가능자', '학사 이상'], 'preferred' => ['논문 경험']]]]]]]);

        return new Collection([$p]);
    }

    public function test_AI_분석을_정리해_ready_로_저장한다(): void
    {
        $today = CarbonImmutable::parse('2026-12-07');
        $internships = Mockery::mock(JobfitInternshipRepositoryInterface::class);
        $internships->shouldReceive('recentForTrend')->once()->andReturn($this->rows());
        $reports = Mockery::mock(JobfitTrendReportRepositoryInterface::class);
        $reports->shouldReceive('findByDate')->andReturn(null);
        $advisor = Mockery::mock(TrendAdvisorInterface::class);
        $advisor->shouldReceive('available')->andReturn(true);
        $advisor->shouldReceive('model')->andReturn('claude-test');
        $advisor->shouldReceive('analyze')->once()->with(Mockery::on(fn ($stats) => $stats['total'] === 1), Mockery::on(function ($digests) {
            return $digests[0]['institute'] === '한국전자통신연구원' && str_contains($digests[0]['requirements'], 'Python 가능자') && $digests[0]['bachelor_ok'] === true;
        }))->andReturn(['headline' => 'AI 공고가 늘었어요', 'summary' => 's', 'insights' => [], 'hot_skills' => ['Python'], 'field_notes' => [], 'learning' => []]);
        $reports->shouldReceive('saveForDate')->once()->with($today, Mockery::on(function ($data) {
            return $data['status'] === 'ready' && $data['analysis']['headline'] === 'AI 공고가 늘었어요' && $data['model'] === 'claude-test';
        }))->andReturn(new JobfitTrendReport);

        (new TrendService($internships, $reports, new TrendStatsBuilder, $advisor))->analyze($today);
    }

    public function test_AI_가_실패하면_집계만_저장한다(): void
    {
        $today = CarbonImmutable::parse('2026-12-07');
        $internships = Mockery::mock(JobfitInternshipRepositoryInterface::class);
        $internships->shouldReceive('recentForTrend')->andReturn($this->rows());
        $reports = Mockery::mock(JobfitTrendReportRepositoryInterface::class);
        $reports->shouldReceive('findByDate')->andReturn(null);
        $advisor = Mockery::mock(TrendAdvisorInterface::class);
        $advisor->shouldReceive('available')->andReturn(true);
        $advisor->shouldReceive('analyze')->andThrow(new TrendAdvisorException('busy'));
        $reports->shouldReceive('saveForDate')->once()->with($today, Mockery::on(fn ($d) => $d['status'] === 'stats_only' && $d['analysis'] === null && $d['stats']['total'] === 1))
            ->andReturn(new JobfitTrendReport);

        (new TrendService($internships, $reports, new TrendStatsBuilder, $advisor))->analyze($today);
    }

    public function test_오늘_분석이_이미_있으면_다시_하지_않는다(): void
    {
        $today = CarbonImmutable::parse('2026-12-07');
        $existing = new JobfitTrendReport;
        $existing->forceFill(['status' => 'ready', 'report_date' => '2026-12-07']);
        $internships = Mockery::mock(JobfitInternshipRepositoryInterface::class);
        $internships->shouldNotReceive('recentForTrend');
        $reports = Mockery::mock(JobfitTrendReportRepositoryInterface::class);
        $reports->shouldReceive('findByDate')->andReturn($existing);
        $advisor = Mockery::mock(TrendAdvisorInterface::class);

        $this->assertSame($existing, (new TrendService($internships, $reports, new TrendStatsBuilder, $advisor))->analyze($today));
    }

    public function test_요건_발췌는_자격·우대·업무_문장만_짧게(): void
    {
        $text = TrendService::requirementsExcerpt(['overview' => '개요는 빼고', 'groups' => [['positions' => [['duties' => '데이터 분석', 'requirements' => ['학사', '학사']]]]]]);
        $this->assertSame('데이터 분석 / 학사', $text);
        $this->assertSame('', TrendService::requirementsExcerpt(null));
    }
}
