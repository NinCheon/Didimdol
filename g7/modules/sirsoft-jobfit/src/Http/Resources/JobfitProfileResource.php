<?php

namespace Modules\Sirsoft\Jobfit\Http\Resources;

use App\Http\Resources\BaseApiResource;
use Illuminate\Http\Request;

class JobfitProfileResource extends BaseApiResource
{
    public function toArray(Request $request): array
    {
        return [
            'region' => $this->region,
            'target_roles' => $this->target_roles,
            'prepared_requirement_keys' => $this->prepared_requirement_keys,
            'preferred_work_tags' => $this->preferred_work_tags,
            'avoid_work_tags' => $this->avoid_work_tags,
            'experience_summary' => $this->experience_summary,
            'interest_fields' => $this->interest_fields ?? [],
            'interest_note' => $this->interest_note,
            'experience_note' => $this->experience_note,
            'explore_note' => $this->explore_note,
            'next_step' => $this->next_step,
            ...$this->formatTimestamps(),
            ...$this->resourceMeta($request),
        ];
    }
}
