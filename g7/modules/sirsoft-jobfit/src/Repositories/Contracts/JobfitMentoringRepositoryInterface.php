<?php

namespace Modules\Sirsoft\Jobfit\Repositories\Contracts;

use Illuminate\Support\Collection;
use Modules\Sirsoft\Jobfit\Models\JobfitMentoringMessage;
use Modules\Sirsoft\Jobfit\Models\JobfitMentoringRoom;
use Modules\Sirsoft\Jobfit\Models\JobfitMentoringSlot;

/**
 * 멘토링 미팅룸 · 일정 제안 · 채팅 메시지
 */
interface JobfitMentoringRepositoryInterface
{
    public function findRoomByPost(int $postId): ?JobfitMentoringRoom;

    /**
     * 질문 글의 미팅룸을 찾거나 만듭니다 (동시에 열어도 하나만 생긴다).
     */
    public function firstOrCreateRoom(int $postId, int $menteeUserId): JobfitMentoringRoom;

    /**
     * 멘티·멘토 회원 정보(이름·닉네임)를 함께 읽어 둡니다.
     */
    public function loadParticipants(JobfitMentoringRoom $room): JobfitMentoringRoom;

    /**
     * 일정 제안 목록 (제안한 회원 포함, 시작 시각 순).
     *
     * @return Collection<int, JobfitMentoringSlot>
     */
    public function slotsForRoom(int $roomId, int $limit): Collection;

    public function findSlot(int $roomId, int $slotId): ?JobfitMentoringSlot;

    /**
     * 이 회원이 이 방에 낸, 아직 답을 받지 못한 제안 수.
     */
    public function countOpenSlotsBy(int $roomId, int $userId): int;

    /**
     * @param  array<string, mixed>  $data
     */
    public function createSlot(array $data): JobfitMentoringSlot;

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateSlot(JobfitMentoringSlot $slot, array $data): JobfitMentoringSlot;

    /**
     * 제안 하나를 수락해 일정을 확정합니다 — 나머지 제안은 거절로 닫는다 (한 트랜잭션).
     */
    public function confirm(JobfitMentoringRoom $room, JobfitMentoringSlot $slot, int $mentorUserId, int $responderUserId): JobfitMentoringRoom;

    /**
     * 비어 있는 멘토 자리를 이 회원이 맡습니다 (이미 다른 멘토가 맡았으면 그대로 둔다 — 결과는 돌려준 방으로 확인).
     */
    public function claimMentor(JobfitMentoringRoom $room, int $mentorUserId): JobfitMentoringRoom;

    /**
     * 확정된 일정을 취소하고 다시 조율 상태로 돌립니다. 멘토 자리는 $releaseMentor 일 때만 비운다(탈퇴 정리).
     */
    public function resetSchedule(JobfitMentoringRoom $room, bool $releaseMentor = false): JobfitMentoringRoom;

    /**
     * 이 번호보다 뒤에 온 메시지 (보낸 회원 포함, 오래된 순).
     *
     * @return Collection<int, JobfitMentoringMessage>
     */
    public function messagesAfter(int $roomId, int $afterId, int $limit): Collection;

    public function createMessage(int $roomId, int $userId, string $body): JobfitMentoringMessage;

    /**
     * 탈퇴·삭제하는 회원의 미팅룸 기록을 정리합니다.
     *
     * 멘티였던 방은 메시지·제안과 함께 지우고, 멘토였던 방은 일정을 비워 다시 조율 상태로 돌린다.
     * 다른 방에 남긴 그 회원의 메시지·제안도 지운다.
     */
    public function purgeForUser(int $userId): void;
}
