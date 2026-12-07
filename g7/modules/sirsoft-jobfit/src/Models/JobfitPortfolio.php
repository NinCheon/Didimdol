<?php

namespace Modules\Sirsoft\Jobfit\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 포트폴리오 정리 결과 (회원당 1건)
 *
 * 원본 PDF 는 저장하지 않는다 — 정리에만 쓰고 요청이 끝나면 사라진다. 파일 이름만 남겨 화면에 출처를 보여 준다.
 */
class JobfitPortfolio extends Model
{
    protected $table = 'jobfit_portfolios';

    protected $fillable = [
        'user_id',
        'github_url',
        'pdf_name',
        'summary',
        'model',
        'analyzed_at',
    ];

    protected function casts(): array
    {
        return [
            'summary' => 'array',
            'analyzed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
