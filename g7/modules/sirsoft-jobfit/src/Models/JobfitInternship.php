<?php

namespace Modules\Sirsoft\Jobfit\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Sirsoft\Jobfit\Enums\InternshipCategory;
use Modules\Sirsoft\Jobfit\Enums\InternshipStatus;

/**
 * 정부출연연구기관 인턴 공고 (각 기관 홈페이지 채용 게시판에서 수집)
 */
class JobfitInternship extends Model
{
    protected $table = 'jobfit_internships';

    protected $fillable = [
        'content_text',
        'attachments',
        'content_read_at',
        'content_status',
        'content_summary',
        'content_summary_at',
        'content_summary_status',
        'content_summary_model',
        'source',
        'source_key',
        'institute_code',
        'institute_name',
        'title',
        'category',
        'fields',
        'targets',
        'region',
        'posted_on',
        'apply_start_on',
        'apply_end_on',
        'deadline_origin',
        'source_url',
        'original_url',
        'status',
        'detail_checked_at',
    ];

    protected function casts(): array
    {
        return [
            'category' => InternshipCategory::class,
            'status' => InternshipStatus::class,
            'fields' => 'array',
            'targets' => 'array',
            'posted_on' => 'date',
            'apply_start_on' => 'date',
            'apply_end_on' => 'date',
            'detail_checked_at' => 'datetime',
            'attachments' => 'array',
            'content_read_at' => 'datetime',
            'content_summary' => 'array',
            'content_summary_at' => 'datetime',
        ];
    }
}
