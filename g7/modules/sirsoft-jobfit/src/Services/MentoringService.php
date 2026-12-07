<?php

namespace Modules\Sirsoft\Jobfit\Services;

use App\Contracts\Extension\CacheInterface;
use App\Models\User;
use Carbon\CarbonImmutable;
use Modules\Sirsoft\Jobfit\Enums\MentoringRole;
use Modules\Sirsoft\Jobfit\Enums\MentoringRoomStatus;
use Modules\Sirsoft\Jobfit\Enums\MentoringSlotStatus;
use Modules\Sirsoft\Jobfit\Models\JobfitMentoringMessage;
use Modules\Sirsoft\Jobfit\Models\JobfitMentoringRoom;
use Modules\Sirsoft\Jobfit\Models\JobfitMentoringSlot;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitMentoringRepositoryInterface;
use Modules\Sirsoft\Jobfit\Services\Mentoring\MentoringException;
use Modules\Sirsoft\Jobfit\Services\Mentoring\MentoringPostLookupInterface;
use Modules\Sirsoft\Jobfit\Support\SiteDate;

/**
 * 멘토링 미팅룸 — 질문 글에서 일정을 정하고, 정한 시간에 멘티·멘토 두 사람만 들어가 채팅한다
 *
 * 일정 조율
 *   - 멘티(질문 작성자)와 멘토(멘토 권한 회원)가 시작 시각을 제안한다.
 *   - 멘티가 낸 제안은 멘토 누구나 수락할 수 있고, 수락한 멘토가 그 방의 멘토가 된다.
 *   - 멘토가 낸 제안은 멘티가 수락하거나 거절한다. 제안한 사람은 언제든 철회할 수 있다.
 *   - 하나가 수락되면 나머지 제안은 닫히고 방은 「일정 확정」이 된다. 멘티·멘토 누구든 확정을 취소하면 다시 조율한다.
 *
 * 미팅룸
 *   - 확정 시각 10분 전부터, 미팅 길이 + 30분이 지날 때까지 열린다.
 *   - 그 방의 멘티와 확정된 멘토만 들어간다. 대화는 두 사람만 읽는다.
 *   - 위치·접속 신호는 모듈 캐시에만 잠깐 두고(몇 초), 채팅 메시지만 저장한다.
 */
class MentoringService
{
    /** 확정 시각 몇 분 전부터 들어갈 수 있는지 */
    public const OPEN_BEFORE_MINUTES = 10;

    /** 미팅 길이가 끝난 뒤 몇 분까지 머물 수 있는지 */
    public const GRACE_AFTER_MINUTES = 30;

    /** 한 회원이 한 방에 동시에 걸어 둘 수 있는 제안 수 */
    public const MAX_OPEN_SLOTS = 3;

    /** 화면에 보여 줄 최근 제안 수 */
    public const SLOT_LIMIT = 30;

    /** 한 번에 내려 줄 메시지 수 */
    public const MESSAGE_LIMIT = 100;

    /** 이 시간(초) 동안 신호가 없으면 상대가 방을 나간 것으로 본다 — 화면은 2초마다 신호를 보낸다 */
    public const PRESENCE_WINDOW = 12;

    public function __construct(
        private JobfitMentoringRepositoryInterface $repository,
        private MentoringPostLookupInterface $posts,
        private MemberTypeService $members,
        private CacheInterface $cache,
    ) {}

    /**
     * 질문 글의 미팅룸 (처음 열면 만든다).
     *
     * @throws MentoringException 질문 글이 없거나 작성자를 알 수 없을 때 (404)
     */
    public function roomForPost(int $postId): JobfitMentoringRoom
    {
        $post = $this->posts->find($postId);
        if ($post === null || $post['user_id'] === null) {
            throw new MentoringException('post_not_found', 404);
        }

        $room = $this->repository->firstOrCreateRoom($post['id'], $post['user_id']);

        return $this->repository->loadParticipants($room);
    }

    /**
     * 이 회원이 이 방에서 어떤 자리인지.
     */
    public function roleOf(JobfitMentoringRoom $room, User $user): MentoringRole
    {
        $userId = (int) $user->id;
        if ($userId === $room->mentee_user_id) {
            return MentoringRole::Mentee;
        }
        if ($room->mentor_user_id !== null) {
            return $room->mentor_user_id === $userId ? MentoringRole::Mentor : MentoringRole::Visitor;
        }

        return $this->members->isMentorOrAbove($user) ? MentoringRole::Mentor : MentoringRole::Visitor;
    }

    /**
     * 질문 글 화면에 보여 줄 미팅룸 상태.
     *
     * @return array<string, mixed>
     */
    public function state(JobfitMentoringRoom $room, User $user, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $role = $this->roleOf($room, $user);
        $window = $this->window($room, $now);
        $participant = $this->isParticipant($room, $user);
        $confirmed = $room->status === MentoringRoomStatus::Confirmed;

        $slots = [];
        if ($role !== MentoringRole::Visitor) {
            foreach ($this->repository->slotsForRoom($room->id, self::SLOT_LIMIT) as $slot) {
                $slots[] = $this->slotView($slot, $room, $user, $role, $now);
            }
        }

        return [
            'room_id' => $room->id,
            'post_id' => $room->post_id,
            'role' => $role->value,
            'status' => $room->status->value,
            'mentee_name' => $this->displayName($room->mentee),
            'mentor_name' => $room->mentor !== null ? $this->displayName($room->mentor) : null,
            'scheduled_at' => $room->scheduled_at?->toIso8601String(),
            'scheduled_label' => $room->scheduled_at !== null ? $this->timeLabel($room->scheduled_at) : null,
            'duration_minutes' => $room->duration_minutes,
            'opens_at' => $window['opens_at']?->toIso8601String(),
            'opens_label' => $window['opens_at'] !== null ? $this->timeLabel($window['opens_at']) : null,
            'closes_at' => $window['closes_at']?->toIso8601String(),
            'window' => $window['state'],
            'is_participant' => $participant,
            'can_enter' => $participant && $window['state'] === 'open',
            'can_propose' => $role !== MentoringRole::Visitor && ! $confirmed
                && $this->repository->countOpenSlotsBy($room->id, (int) $user->id) < self::MAX_OPEN_SLOTS,
            'can_cancel' => $participant && $confirmed && $window['state'] !== 'ended',
            'slots' => $slots,
        ];
    }

    /**
     * 시작 시각을 제안합니다.
     *
     * @throws MentoringException
     */
    public function propose(JobfitMentoringRoom $room, User $user, CarbonImmutable $startsAt): JobfitMentoringSlot
    {
        $role = $this->roleOf($room, $user);
        if ($role === MentoringRole::Visitor) {
            throw new MentoringException('forbidden', 403);
        }
        if ($room->status === MentoringRoomStatus::Confirmed) {
            throw new MentoringException('already_confirmed', 409);
        }
        if ($this->repository->countOpenSlotsBy($room->id, (int) $user->id) >= self::MAX_OPEN_SLOTS) {
            throw new MentoringException('too_many_slots', 422);
        }

        return $this->repository->createSlot([
            'room_id' => $room->id,
            'proposed_by' => (int) $user->id,
            'proposer_role' => $role->value,
            'starts_at' => $startsAt->utc(),
            'status' => MentoringSlotStatus::Proposed->value,
        ]);
    }

    /**
     * 제안을 수락해 일정을 확정합니다.
     *
     * @throws MentoringException
     */
    public function accept(JobfitMentoringRoom $room, User $user, int $slotId, ?CarbonImmutable $now = null): JobfitMentoringRoom
    {
        $now ??= CarbonImmutable::now();
        $slot = $this->openSlot($room, $slotId);
        if ($room->status === MentoringRoomStatus::Confirmed) {
            throw new MentoringException('already_confirmed', 409);
        }
        if (! $this->canAccept($slot, $room, $user)) {
            throw new MentoringException('forbidden', 403);
        }
        if ($slot->starts_at->lessThan($now)) {
            throw new MentoringException('slot_past', 422);
        }

        $mentorId = $slot->proposer_role === MentoringRole::Mentor ? $slot->proposed_by : (int) $user->id;
        $room = $this->repository->confirm($room, $slot, $mentorId, (int) $user->id);

        return $this->repository->loadParticipants($room);
    }

    /**
     * 제안을 거절(상대) 또는 철회(제안한 사람)합니다.
     *
     * 멘티가 낸 제안은 여러 멘토에게 열려 있어 멘토 한 사람이 거절해 닫지 않는다 — 멘토는 수락만 한다.
     *
     * @throws MentoringException
     */
    public function decline(JobfitMentoringRoom $room, User $user, int $slotId): JobfitMentoringSlot
    {
        $slot = $this->openSlot($room, $slotId);
        $userId = (int) $user->id;

        if ($slot->proposed_by === $userId) {
            return $this->repository->updateSlot($slot, ['status' => MentoringSlotStatus::Withdrawn->value]);
        }
        if ($slot->proposer_role === MentoringRole::Mentor && $userId === $room->mentee_user_id) {
            return $this->repository->updateSlot($slot, ['status' => MentoringSlotStatus::Declined->value, 'responded_by' => $userId]);
        }

        throw new MentoringException('forbidden', 403);
    }

    /**
     * 확정된 일정을 취소합니다 (멘티 또는 확정된 멘토).
     *
     * @throws MentoringException
     */
    public function cancel(JobfitMentoringRoom $room, User $user): JobfitMentoringRoom
    {
        if (! $this->isParticipant($room, $user)) {
            throw new MentoringException('forbidden', 403);
        }
        if ($room->status !== MentoringRoomStatus::Confirmed) {
            throw new MentoringException('not_confirmed', 409);
        }

        $room = $this->repository->resetSchedule($room);

        return $this->repository->loadParticipants($room);
    }

    /**
     * 미팅룸에 들어갑니다 — 두 사람의 이름과 열린 시간을 돌려준다.
     *
     * @return array<string, mixed>
     *
     * @throws MentoringException 참여자가 아니거나(403) 열린 시간이 아닐 때(423)
     */
    public function enter(JobfitMentoringRoom $room, User $user, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $this->guardOpen($room, $user, $now);
        $role = $this->roleOf($room, $user);
        $window = $this->window($room, $now);

        return [
            'room_id' => $room->id,
            'post_id' => $room->post_id,
            'me' => ['role' => $role->value, 'name' => $this->displayName($role === MentoringRole::Mentee ? $room->mentee : $room->mentor)],
            'peer' => [
                'role' => $role === MentoringRole::Mentee ? MentoringRole::Mentor->value : MentoringRole::Mentee->value,
                'name' => $this->displayName($role === MentoringRole::Mentee ? $room->mentor : $room->mentee),
            ],
            'scheduled_label' => $room->scheduled_at !== null ? $this->timeLabel($room->scheduled_at) : null,
            'closes_at' => $window['closes_at']?->toIso8601String(),
            'closes_label' => $window['closes_at'] !== null ? $this->timeLabel($window['closes_at']) : null,
        ];
    }

    /**
     * 위치 신호를 남기고, 상대의 위치와 새 메시지를 돌려줍니다.
     *
     * @param  array{x: float, z: float, ry: float, moving: bool}  $position  내 아바타 위치
     * @param  int  $afterId  화면이 마지막으로 받은 메시지 번호
     * @return array<string, mixed>
     *
     * @throws MentoringException
     */
    public function sync(JobfitMentoringRoom $room, User $user, array $position, int $afterId, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $this->guardOpen($room, $user, $now);
        $role = $this->roleOf($room, $user);

        $key = 'mentoring.presence.'.$room->id;
        $seen = $this->cache->get($key, []);
        $seen = is_array($seen) ? $seen : [];
        $seen[$role->value] = [
            'x' => round($position['x'], 2),
            'z' => round($position['z'], 2),
            'ry' => round($position['ry'], 3),
            'moving' => (bool) $position['moving'],
            'at' => $now->getTimestamp(),
        ];
        $this->cache->put($key, $seen, self::PRESENCE_WINDOW * 5);

        $peerRole = $role === MentoringRole::Mentee ? MentoringRole::Mentor : MentoringRole::Mentee;
        $peer = $seen[$peerRole->value] ?? null;
        $peerOnline = is_array($peer) && ($peer['at'] ?? 0) >= $now->getTimestamp() - self::PRESENCE_WINDOW;

        return [
            'peer' => $peerOnline ? [
                'role' => $peerRole->value,
                'x' => (float) $peer['x'],
                'z' => (float) $peer['z'],
                'ry' => (float) $peer['ry'],
                'moving' => (bool) $peer['moving'],
            ] : null,
            'messages' => $this->messageViews($room, $user, $afterId),
            'window' => $this->window($room, $now)['state'],
        ];
    }

    /**
     * 채팅 메시지를 보냅니다.
     *
     * @return array<string, mixed> 화면에 그릴 메시지
     *
     * @throws MentoringException
     */
    public function sendMessage(JobfitMentoringRoom $room, User $user, string $body, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $this->guardOpen($room, $user, $now);
        $body = self::cleanMessage($body);
        if ($body === '') {
            throw new MentoringException('empty_message', 422);
        }

        $message = $this->repository->createMessage($room->id, (int) $user->id, $body);
        $message->setRelation('user', $user);

        return $this->messageView($message, $room, $user);
    }

    /**
     * 탈퇴·삭제 회원의 미팅룸 기록을 정리합니다.
     */
    public function purgeForUser(int $userId): void
    {
        $this->repository->purgeForUser($userId);
    }

    /**
     * 메시지를 정리합니다 — 제어 문자 제거, 줄바꿈은 두 줄까지, 앞뒤 공백 제거.
     */
    public static function cleanMessage(string $body): string
    {
        $body = str_replace(["\r\n", "\r"], "\n", $body);
        $body = (string) preg_replace('/[^\P{Cc}\n\t]+|\p{Cf}+/u', '', $body);
        $body = (string) preg_replace("/[ \t]+/u", ' ', $body);
        $body = (string) preg_replace("/\n{3,}/u", "\n\n", $body);

        return trim($body);
    }

    /**
     * 열린 시간 (확정 전이면 null).
     *
     * @return array{state: string, opens_at: CarbonImmutable|null, closes_at: CarbonImmutable|null}
     */
    public function window(JobfitMentoringRoom $room, CarbonImmutable $now): array
    {
        if ($room->status !== MentoringRoomStatus::Confirmed || $room->scheduled_at === null) {
            return ['state' => 'not_scheduled', 'opens_at' => null, 'closes_at' => null];
        }

        $opens = $room->scheduled_at->subMinutes(self::OPEN_BEFORE_MINUTES);
        $closes = $room->scheduled_at->addMinutes($room->duration_minutes + self::GRACE_AFTER_MINUTES);
        $state = $now->lessThan($opens) ? 'before' : ($now->greaterThan($closes) ? 'ended' : 'open');

        return ['state' => $state, 'opens_at' => $opens, 'closes_at' => $closes];
    }

    public function isParticipant(JobfitMentoringRoom $room, User $user): bool
    {
        $userId = (int) $user->id;

        return $userId === $room->mentee_user_id
            || ($room->mentor_user_id !== null && $userId === $room->mentor_user_id);
    }

    /**
     * 사이트 시간대로 쓴 시각 (예: 12월 9일 (수) 오후 7:00).
     */
    public function timeLabel(CarbonImmutable $at): string
    {
        return $at->setTimezone(SiteDate::timezone())
            ->locale(app()->getLocale())
            ->isoFormat(__('sirsoft-jobfit::messages.mentoring.time_format'));
    }

    // ------------------------------------------------------------------ 내부

    /**
     * @throws MentoringException
     */
    private function guardOpen(JobfitMentoringRoom $room, User $user, CarbonImmutable $now): void
    {
        if (! $this->isParticipant($room, $user)) {
            throw new MentoringException('not_participant', 403);
        }
        $state = $this->window($room, $now)['state'];
        if ($state !== 'open') {
            throw new MentoringException('room_'.$state, 423);
        }
    }

    /**
     * @throws MentoringException
     */
    private function openSlot(JobfitMentoringRoom $room, int $slotId): JobfitMentoringSlot
    {
        $slot = $this->repository->findSlot($room->id, $slotId);
        if ($slot === null) {
            throw new MentoringException('slot_not_found', 404);
        }
        if ($slot->status !== MentoringSlotStatus::Proposed) {
            throw new MentoringException('slot_closed', 409);
        }

        return $slot;
    }

    private function canAccept(JobfitMentoringSlot $slot, JobfitMentoringRoom $room, User $user): bool
    {
        if ($slot->status !== MentoringSlotStatus::Proposed || $slot->proposed_by === (int) $user->id) {
            return false;
        }

        $role = $this->roleOf($room, $user);

        return $slot->proposer_role === MentoringRole::Mentor
            ? $role === MentoringRole::Mentee
            : $role === MentoringRole::Mentor;
    }

    /**
     * @return array<string, mixed>
     */
    private function slotView(JobfitMentoringSlot $slot, JobfitMentoringRoom $room, User $user, MentoringRole $role, CarbonImmutable $now): array
    {
        $open = $slot->status === MentoringSlotStatus::Proposed;
        $mine = $slot->proposed_by === (int) $user->id;
        $past = $slot->starts_at->lessThan($now);

        return [
            'id' => $slot->id,
            'starts_at' => $slot->starts_at->toIso8601String(),
            'label' => $this->timeLabel($slot->starts_at),
            'proposer_role' => $slot->proposer_role->value,
            'proposer_name' => $this->displayName($slot->proposer),
            'status' => $slot->status->value,
            'mine' => $mine,
            'past' => $past,
            'can_accept' => $open && ! $past && $room->status !== MentoringRoomStatus::Confirmed && $this->canAccept($slot, $room, $user),
            'can_decline' => $open && ! $mine && $slot->proposer_role === MentoringRole::Mentor && $role === MentoringRole::Mentee,
            'can_withdraw' => $open && $mine,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function messageViews(JobfitMentoringRoom $room, User $user, int $afterId): array
    {
        $views = [];
        foreach ($this->repository->messagesAfter($room->id, max(0, $afterId), self::MESSAGE_LIMIT) as $message) {
            $views[] = $this->messageView($message, $room, $user);
        }

        return $views;
    }

    /**
     * @return array<string, mixed>
     */
    private function messageView(JobfitMentoringMessage $message, JobfitMentoringRoom $room, User $user): array
    {
        $created = $message->created_at instanceof CarbonImmutable ? $message->created_at : CarbonImmutable::now();

        return [
            'id' => $message->id,
            'body' => $message->body,
            'mine' => $message->user_id === (int) $user->id,
            'sender_role' => $message->user_id === $room->mentee_user_id ? MentoringRole::Mentee->value : MentoringRole::Mentor->value,
            'sender_name' => $this->displayName($message->user),
            'time_label' => $created->setTimezone(SiteDate::timezone())->format('H:i'),
        ];
    }

    private function displayName(?User $user): string
    {
        if ($user === null) {
            return (string) __('sirsoft-jobfit::messages.mentoring.unknown_member');
        }
        $name = trim((string) ($user->nickname ?: $user->name));

        return $name !== '' ? mb_substr($name, 0, 20) : (string) __('sirsoft-jobfit::messages.mentoring.unknown_member');
    }
}
