<?php

namespace Modules\Sirsoft\Jobfit\Tests\Unit\Services\Trend;

use Carbon\CarbonImmutable;
use Modules\Sirsoft\Jobfit\Models\JobfitInternship;
use Modules\Sirsoft\Jobfit\Services\Trend\TrendStatsBuilder;
use Modules\Sirsoft\Jobfit\Tests\ModuleTestCase;

/**
 * 정출연 채용 트렌드 집계 — 숫자의 단일 출처 (AI 는 이 숫자를 읽어 문장만 쓴다)
 */
class TrendStatsBuilderTest extends ModuleTestCase
{
    private function posting(int $id, string $code, string $category, array $fields, string $posted, ?string $end, string $status = 'published', string $source = 'institute'): JobfitInternship
    {
        $p = new JobfitInternship;
        $p->forceFill([
            'id' => $id, 'source' => $source, 'institute_code' => $code, 'institute_name' => $code, 'title' => "공고 {$id}",
            'category' => $category, 'fields' => $fields, 'region' => '대전', 'posted_on' => $posted, 'apply_end_on' => $end, 'status' => $status,
        ]);

        return $p;
    }

    public function test_구분·분야·기관·학력·접수_중·이번_주·마감_임박을_센다(): void
    {
        config(['app.timezone' => 'UTC']);
        $today = CarbonImmutable::parse('2026-12-07'); // 월요일
        $rows = [
            $this->posting(1, 'etri', 'research', ['it', 'ai'], '2026-12-06', '2026-12-10'),
            $this->posting(2, 'etri', 'job', ['it'], '2026-12-01', '2026-12-20'),
            $this->posting(3, 'kimm', 'experience', ['mech'], '2026-11-20', '2026-11-30'),
            $this->posting(4, 'krict', 'job', ['chem'], '2026-12-03', '2026-12-12', 'hidden', 'alio'),
            $this->posting(5, 'kimm', 'research', ['mech'], '2026-10-20', null),
        ];

        $stats = (new TrendStatsBuilder)->build($rows, $today);

        $this->assertSame(5, $stats['total']);
        $this->assertSame(3, $stats['open_now']); // 1·2·4 (3 은 마감, 5 는 마감일 모름)
        $this->assertSame(3, $stats['new_this_week']); // 12-01 ~ 12-07 (12-01·12-03·12-06)
        $this->assertSame(4, $stats['bachelor_eligible']);
        $this->assertSame(1, $stats['graduate_only']);
        $this->assertSame(['research' => 2, 'experience' => 1, 'admin' => 0, 'job' => 2], $stats['by_category']);
        $this->assertSame(['mech' => 2, 'it' => 2, 'chem' => 1, 'ai' => 1], $stats['by_field']);
        $this->assertSame(['mech', 'it', 'chem'], $stats['top_fields']);
        // 같은 수면 이름순 — 기계연(ㄱ)이 전자통신연(ㅈ)보다 앞
        $this->assertSame(['한국기계연구원', '한국전자통신연구원', '한국화학연구원'], array_column($stats['top_institutes'], 'name'));
        $this->assertSame(2, $stats['top_institutes'][0]['count']);
        $this->assertSame(['institute' => 4, 'alio' => 1], $stats['sources']);
        // 마감 임박은 공개 공고만 (숨긴 4 는 빼고), 마감일 순
        $this->assertSame([1], array_column($stats['closing_soon'], 'id'));
        $this->assertSame(3, $stats['closing_soon'][0]['d_day']);
        $this->assertCount(TrendStatsBuilder::WEEKS, $stats['weekly']);
        $this->assertSame(['week_start' => '2026-12-07', 'count' => 0], end($stats['weekly']));
        $this->assertSame(3, $stats['weekly'][6]['count']); // 11-30 주: 12-01·12-03·12-06
    }

    public function test_공고가_없으면_0과_빈_목록(): void
    {
        $stats = (new TrendStatsBuilder)->build([], CarbonImmutable::parse('2026-12-07'));
        $this->assertSame(0, $stats['total']);
        $this->assertSame([], $stats['top_fields']);
        $this->assertSame('flat', $stats['momentum']);
    }
}
