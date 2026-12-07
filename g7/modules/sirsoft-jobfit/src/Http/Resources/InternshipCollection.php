<?php

namespace Modules\Sirsoft\Jobfit\Http\Resources;

use App\Http\Resources\BaseApiCollection;
use App\Http\Resources\Traits\HasAbilityCheck;
use Illuminate\Http\Request;

/**
 * 정부출연연구기관 인턴 공고 목록 (페이지네이션)
 */
class InternshipCollection extends BaseApiCollection
{
    use HasAbilityCheck;

    public $collects = InternshipResource::class;

    /** 관리자 목록이면 true — 관리 필드와 권한 정보를 싣는다 */
    private bool $admin = false;

    public function forAdmin(): static
    {
        $this->admin = true;

        return $this;
    }

    public function toArray(Request $request): array
    {
        $data = [
            'data' => $this->collection->map(fn (InternshipResource $item) => $this->admin
                ? (new AdminInternshipResource($item->resource))->toArray($request)
                : $item->toArray($request)),
            'meta' => [
                'current_page' => $this->resource->currentPage(),
                'last_page' => $this->resource->lastPage(),
                'per_page' => $this->resource->perPage(),
                'total' => $this->resource->total(),
            ],
        ];

        if ($this->admin) {
            $data['abilities'] = $this->resolveAbilitiesFromMap([
                'can_update' => 'sirsoft-jobfit.internships.update',
                'can_delete' => 'sirsoft-jobfit.internships.delete',
            ], $request->user());
        }

        return $data;
    }
}
