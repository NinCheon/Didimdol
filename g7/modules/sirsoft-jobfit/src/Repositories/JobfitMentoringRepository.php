<?php

namespace Modules\Sirsoft\Jobfit\Repositories;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Sirsoft\Jobfit\Enums\MentoringRoomStatus;
use Modules\Sirsoft\Jobfit\Enums\MentoringSlotStatus;
use Modules\Sirsoft\Jobfit\Models\JobfitMentoringMessage;
use Modules\Sirsoft\Jobfit\Models\JobfitMentoringRoom;
use Modules\Sirsoft\Jobfit\Models\JobfitMentoringSlot;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitMentoringRepositoryInterface;

class JobfitMentoringRepository implements JobfitMentoringRepositoryInterface
{
    /** 화면에 이름을 보여 줄 때 읽는 회원 컬럼 */
    private const USER_COLUMNS = 'id,name,nickname';

    public function findRoomByPost(int $postId): ?JobfitMentoringRoom
    {
        return JobfitMentoringRoom::query()->where('post_id', $postId)->first();
    }

    public function firstOrCreateRoom(int $postId, int $menteeUserId): JobfitMentoringRoom
    {
        $room = $this->findRoomByPost($postId);
        if ($room !== null) {
            return $room;
        }

        try {
            return JobfitMentoringRoom::query()->create([
                'post_id' => $postId,
                'mentee_user_id' => $menteeUserId,
                'status' => MentoringRoomStatus::Scheduling->value,
            ]);
        } catch (UniqueConstraintViolationException) {
            // 두 사람이 같은 순간 처음 열었다 — 먼저 만들어진 방을 쓴다
            return JobfitMentoringRoom::query()->where('post_id', $postId)->firstOrFail();
        }
    }

    public function loadParticipants(JobfitMentoringRoom $room): JobfitMentoringRoom
    {
        return $room->load(['mentee:'.self::USER_COLUMNS, 'mentor:'.self::USER_COLUMNS]);
    }

    public function slotsForRoom(int $roomId, int $limit): Collection
    {
        // 방 하나의 제안은 회원당 열린 제안 수가 묶여 있어 작지만, 닫힌 제안이 쌓일 수 있어 최근 것만 읽는다
        return JobfitMentoringSlot::query()
            ->with('proposer:'.self::USER_COLUMNS)
            ->where('room_id', $roomId)
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->sortBy(fn (JobfitMentoringSlot $s) => [$s->starts_at->getTimestamp(), $s->id])
            ->values();
    }

    public function findSlot(int $roomId, int $slotId): ?JobfitMentoringSlot
    {
        return JobfitMentoringSlot::query()->where('room_id', $roomId)->whereKey($slotId)->first();
    }

    public function countOpenSlotsBy(int $roomId, int $userId): int
    {
        return JobfitMentoringSlot::query()
            ->where('room_id', $roomId)
            ->where('proposed_by', $userId)
            ->where('status', MentoringSlotStatus::Proposed->value)
            ->count();
    }

    public function createSlot(array $data): JobfitMentoringSlot
    {
        return JobfitMentoringSlot::query()->create($data);
    }

    public function updateSlot(JobfitMentoringSlot $slot, array $data): JobfitMentoringSlot
    {
        $slot->update($data);

        return $slot;
    }

    public function confirm(JobfitMentoringRoom $room, JobfitMentoringSlot $slot, int $mentorUserId, int $responderUserId): JobfitMentoringRoom
    {
        return DB::transaction(function () use ($room, $slot, $mentorUserId, $responderUserId) {
            $slot->update(['status' => MentoringSlotStatus::Accepted->value, 'responded_by' => $responderUserId]);
            JobfitMentoringSlot::query()
                ->where('room_id', $room->id)
                ->where('status', MentoringSlotStatus::Proposed->value)
                ->update(['status' => MentoringSlotStatus::Declined->value, 'updated_at' => now()]);
            $room->update([
                'status' => MentoringRoomStatus::Confirmed->value,
                'mentor_user_id' => $mentorUserId,
                'scheduled_at' => $slot->starts_at,
            ]);

            return $room;
        });
    }

    public function claimMentor(JobfitMentoringRoom $room, int $mentorUserId): JobfitMentoringRoom
    {
        // 비어 있을 때만 맡는다 — 두 멘토가 동시에 들어와도 한 사람만 자리를 얻는다
        JobfitMentoringRoom::query()
            ->whereKey($room->id)
            ->whereNull('mentor_user_id')
            ->update(['mentor_user_id' => $mentorUserId, 'updated_at' => now()]);

        return $room->refresh();
    }

    public function resetSchedule(JobfitMentoringRoom $room, bool $releaseMentor = false): JobfitMentoringRoom
    {
        return DB::transaction(function () use ($room, $releaseMentor) {
            JobfitMentoringSlot::query()
                ->where('room_id', $room->id)
                ->where('status', MentoringSlotStatus::Accepted->value)
                ->update(['status' => MentoringSlotStatus::Withdrawn->value, 'updated_at' => now()]);
            $room->update(array_merge([
                'status' => MentoringRoomStatus::Scheduling->value,
                'scheduled_at' => null,
            ], $releaseMentor ? ['mentor_user_id' => null] : []));

            return $room;
        });
    }

    public function messagesAfter(int $roomId, int $afterId, int $limit): Collection
    {
        if ($afterId <= 0) {
            // 처음 들어올 때는 최근 대화만 — 오래된 순으로 돌려준다
            return JobfitMentoringMessage::query()
                ->with('user:'.self::USER_COLUMNS)
                ->where('room_id', $roomId)
                ->orderByDesc('id')
                ->limit($limit)
                ->get()
                ->reverse()
                ->values();
        }

        return JobfitMentoringMessage::query()
            ->with('user:'.self::USER_COLUMNS)
            ->where('room_id', $roomId)
            ->where('id', '>', $afterId)
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    public function createMessage(int $roomId, int $userId, string $body): JobfitMentoringMessage
    {
        return JobfitMentoringMessage::query()->create([
            'room_id' => $roomId,
            'user_id' => $userId,
            'body' => $body,
        ]);
    }

    public function purgeForUser(int $userId): void
    {
        DB::transaction(function () use ($userId) {
            // 한 회원이 쓴 질문·맡은 멘토링 수만큼만 읽는다 (데이터 전체에 비례하지 않는다)
            $menteeRooms = JobfitMentoringRoom::query()->where('mentee_user_id', $userId)->pluck('id');
            if ($menteeRooms->isNotEmpty()) {
                JobfitMentoringMessage::query()->whereIn('room_id', $menteeRooms)->delete();
                JobfitMentoringSlot::query()->whereIn('room_id', $menteeRooms)->delete();
                JobfitMentoringRoom::query()->whereIn('id', $menteeRooms)->delete();
            }

            $mentorRooms = JobfitMentoringRoom::query()->where('mentor_user_id', $userId)->get();
            foreach ($mentorRooms as $room) {
                $this->resetSchedule($room, releaseMentor: true);
            }

            JobfitMentoringMessage::query()->where('user_id', $userId)->delete();
            JobfitMentoringSlot::query()->where('responded_by', $userId)->update(['responded_by' => null]);
            JobfitMentoringSlot::query()->where('proposed_by', $userId)->delete();
        });
    }
}
