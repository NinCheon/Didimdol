<?php

namespace Modules\Sirsoft\Jobfit\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Sirsoft\Jobfit\Enums\MentoringRole;
use Modules\Sirsoft\Jobfit\Enums\MentoringSlotStatus;

/**
 * 멘토링 일정 제안
 *
 * @property int $id
 * @property int $room_id
 * @property int $proposed_by
 * @property MentoringRole $proposer_role
 * @property CarbonImmutable $starts_at
 * @property MentoringSlotStatus $status
 * @property int|null $responded_by
 */
class JobfitMentoringSlot extends Model
{
    protected $table = 'jobfit_mentoring_slots';

    protected $fillable = ['room_id', 'proposed_by', 'proposer_role', 'starts_at', 'status', 'responded_by'];

    protected function casts(): array
    {
        return [
            'room_id' => 'integer',
            'proposed_by' => 'integer',
            'proposer_role' => MentoringRole::class,
            'starts_at' => 'immutable_datetime',
            'status' => MentoringSlotStatus::class,
            'responded_by' => 'integer',
        ];
    }

    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }
}
