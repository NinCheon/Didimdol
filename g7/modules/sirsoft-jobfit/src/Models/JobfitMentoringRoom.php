<?php

namespace Modules\Sirsoft\Jobfit\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Sirsoft\Jobfit\Enums\MentoringRoomStatus;

/**
 * 멘토링 미팅룸 — 멘토링 게시판 질문 글 하나에 하나
 *
 * @property int $id
 * @property int $post_id
 * @property int $mentee_user_id
 * @property int|null $mentor_user_id
 * @property MentoringRoomStatus $status
 * @property CarbonImmutable|null $scheduled_at
 * @property int $duration_minutes
 */
class JobfitMentoringRoom extends Model
{
    protected $table = 'jobfit_mentoring_rooms';

    protected $fillable = ['post_id', 'mentee_user_id', 'mentor_user_id', 'status', 'scheduled_at', 'duration_minutes'];

    protected function casts(): array
    {
        return [
            'post_id' => 'integer',
            'mentee_user_id' => 'integer',
            'mentor_user_id' => 'integer',
            'status' => MentoringRoomStatus::class,
            'scheduled_at' => 'immutable_datetime',
            'duration_minutes' => 'integer',
        ];
    }

    public function mentee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mentee_user_id');
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mentor_user_id');
    }

    public function slots(): HasMany
    {
        return $this->hasMany(JobfitMentoringSlot::class, 'room_id');
    }
}
