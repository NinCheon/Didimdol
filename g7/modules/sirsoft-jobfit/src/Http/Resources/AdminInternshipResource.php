<?php

namespace Modules\Sirsoft\Jobfit\Http\Resources;

use Illuminate\Http\Request;

/**
 * 정부출연연구기관 인턴 공고 (관리자 화면용) — 공개 상태·마감일 출처·원문 확인 시각 포함
 */
class AdminInternshipResource extends InternshipResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'status' => $this->status?->value,
            'deadline_origin' => $this->deadline_origin,
            'original_url' => $this->original_url,
            'detail_checked_at' => $this->detail_checked_at?->toIso8601String(),
        ];
    }
}
