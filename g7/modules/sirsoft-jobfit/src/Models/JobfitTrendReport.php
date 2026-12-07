<?php

namespace Modules\Sirsoft\Jobfit\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * 정부출연연구기관 채용 트렌드 분석 (하루 한 건)
 *
 * @property int $id
 * @property CarbonImmutable $report_date
 * @property array<string, mixed> $stats
 * @property array<string, mixed>|null $analysis
 * @property string $status
 * @property string|null $model
 * @property CarbonImmutable|null $generated_at
 */
class JobfitTrendReport extends Model
{
    public const STATUS_READY = 'ready';

    public const STATUS_STATS_ONLY = 'stats_only';

    protected $table = 'jobfit_trend_reports';

    protected $fillable = ['report_date', 'stats', 'analysis', 'status', 'model', 'generated_at'];

    protected function casts(): array
    {
        return [
            'report_date' => 'immutable_date',
            'stats' => 'array',
            'analysis' => 'array',
            'generated_at' => 'immutable_datetime',
        ];
    }
}
