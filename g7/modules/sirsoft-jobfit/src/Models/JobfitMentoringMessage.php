<?php

namespace Modules\Sirsoft\Jobfit\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 멘토링 미팅룸 채팅 메시지 — 그 방의 멘티·멘토만 읽는다
 *
 * @property int $id
 * @property int $room_id
 * @property int $user_id
 * @property string $body
 */
class JobfitMentoringMessage extends Model
{
    protected $table = 'jobfit_mentoring_messages';

    public const UPDATED_AT = null;

    protected $fillable = ['room_id', 'user_id', 'body'];

    protected function casts(): array
    {
        return [
            'room_id' => 'integer',
            'user_id' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
