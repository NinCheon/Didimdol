<?php

namespace Modules\Sirsoft\Jobfit\Repositories;

use Carbon\CarbonImmutable;
use Modules\Sirsoft\Jobfit\Models\JobfitTrendReport;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitTrendReportRepositoryInterface;

class JobfitTrendReportRepository implements JobfitTrendReportRepositoryInterface
{
    public function latest(): ?JobfitTrendReport
    {
        return JobfitTrendReport::query()->orderByDesc('report_date')->first();
    }

    public function findByDate(CarbonImmutable $date): ?JobfitTrendReport
    {
        return JobfitTrendReport::query()->where('report_date', $date->toDateString())->first();
    }

    public function saveForDate(CarbonImmutable $date, array $data): JobfitTrendReport
    {
        return JobfitTrendReport::query()->updateOrCreate(['report_date' => $date->toDateString()], $data);
    }
}
