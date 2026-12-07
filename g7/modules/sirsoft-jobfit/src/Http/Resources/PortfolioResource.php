<?php

namespace Modules\Sirsoft\Jobfit\Http\Resources;

use App\Http\Resources\BaseApiResource;
use Illuminate\Http\Request;

/**
 * 포트폴리오 정리 결과 (본인만 본다)
 */
class PortfolioResource extends BaseApiResource
{
    public function toArray(Request $request): array
    {
        return [
            'github_url' => $this->github_url,
            'pdf_name' => $this->pdf_name,
            'summary' => $this->summary ?? [],
            'analyzed_at' => $this->analyzed_at?->toIso8601String(),
        ];
    }
}
