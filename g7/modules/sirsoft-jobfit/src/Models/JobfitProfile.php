<?php

namespace Modules\Sirsoft\Jobfit\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobfitProfile extends Model
{
    protected $table = 'jobfit_user_profiles';

    protected $fillable = [
        'user_id',
        'region',
        'target_roles',
        'prepared_requirement_keys',
        'preferred_work_tags',
        'avoid_work_tags',
        'experience_summary',
        'interest_fields',
        'interest_note',
        'experience_note',
        'explore_note',
        'next_step',
    ];

    protected function casts(): array
    {
        return [
            'target_roles' => 'array',
            'prepared_requirement_keys' => 'array',
            'preferred_work_tags' => 'array',
            'avoid_work_tags' => 'array',
            'interest_fields' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
