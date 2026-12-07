<?php

namespace Modules\Sirsoft\Jobfit\Repositories\Contracts;

use Carbon\CarbonImmutable;
use Modules\Sirsoft\Jobfit\Models\JobfitTrendReport;

/**
 * 정부출연연구기관 채용 트렌드 분석
 */
interface JobfitTrendReportRepositoryInterface
{
    /**
     * 가장 최근 분석.
     */
    public function latest(): ?JobfitTrendReport;

    public function findByDate(CarbonImmutable $date): ?JobfitTrendReport;

    /**
     * 그 날짜의 분석을 저장합니다 (있으면 바꾼다).
     *
     * @param  array<string, mixed>  $data
     */
    public function saveForDate(CarbonImmutable $date, array $data): JobfitTrendReport;
}
