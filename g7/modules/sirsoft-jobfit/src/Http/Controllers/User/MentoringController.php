<?php

namespace Modules\Sirsoft\Jobfit\Http\Controllers\User;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\Base\AuthBaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Modules\Sirsoft\Jobfit\Http\Requests\MentoringSyncRequest;
use Modules\Sirsoft\Jobfit\Http\Requests\ProposeMentoringSlotRequest;
use Modules\Sirsoft\Jobfit\Http\Requests\SendMentoringMessageRequest;
use Modules\Sirsoft\Jobfit\Services\Mentoring\MentoringException;
use Modules\Sirsoft\Jobfit\Services\MentoringService;
use Throwable;

/**
 * 멘토링 미팅룸 — 질문 글의 일정 조율과 미팅룸(채팅·위치 신호)
 *
 * 모든 주소는 질문 글 번호({post})로 방을 찾는다. 참여 자격과 열린 시간은 서비스가 판정한다.
 */
class MentoringController extends AuthBaseController
{
    public function __construct(
        private MentoringService $service,
    ) {
        parent::__construct();
    }

    public function show(Request $request, int $post): JsonResponse
    {
        return $this->run(fn () => ResponseHelper::success('sirsoft-jobfit::messages.mentoring.fetched',
            $this->service->state($this->service->roomForPost($post), $request->user())));
    }

    public function propose(ProposeMentoringSlotRequest $request, int $post): JsonResponse
    {
        return $this->run(function () use ($request, $post) {
            $room = $this->service->roomForPost($post);
            $this->service->propose($room, $request->user(), $request->startsAt());

            return ResponseHelper::success('sirsoft-jobfit::messages.mentoring.proposed',
                $this->service->state($room, $request->user()), 201);
        });
    }

    public function accept(Request $request, int $post, int $slot): JsonResponse
    {
        return $this->run(function () use ($request, $post, $slot) {
            $room = $this->service->accept($this->service->roomForPost($post), $request->user(), $slot);

            return ResponseHelper::success('sirsoft-jobfit::messages.mentoring.accepted', $this->service->state($room, $request->user()));
        });
    }

    public function decline(Request $request, int $post, int $slot): JsonResponse
    {
        return $this->run(function () use ($request, $post, $slot) {
            $room = $this->service->roomForPost($post);
            $this->service->decline($room, $request->user(), $slot);

            return ResponseHelper::success('sirsoft-jobfit::messages.mentoring.declined', $this->service->state($room, $request->user()));
        });
    }

    public function cancel(Request $request, int $post): JsonResponse
    {
        return $this->run(function () use ($request, $post) {
            $room = $this->service->cancel($this->service->roomForPost($post), $request->user());

            return ResponseHelper::success('sirsoft-jobfit::messages.mentoring.cancelled', $this->service->state($room, $request->user()));
        });
    }

    public function enter(Request $request, int $post): JsonResponse
    {
        return $this->run(fn () => ResponseHelper::success('sirsoft-jobfit::messages.mentoring.entered',
            $this->service->enter($this->service->roomForPost($post), $request->user())));
    }

    public function sync(MentoringSyncRequest $request, int $post): JsonResponse
    {
        return $this->run(fn () => ResponseHelper::success('sirsoft-jobfit::messages.mentoring.synced',
            $this->service->sync($this->service->roomForPost($post), $request->user(), $request->position(), (int) $request->validated('after', 0))));
    }

    public function message(SendMentoringMessageRequest $request, int $post): JsonResponse
    {
        return $this->run(fn () => ResponseHelper::success('sirsoft-jobfit::messages.mentoring.message_sent', [
            'message' => $this->service->sendMessage($this->service->roomForPost($post), $request->user(), (string) $request->validated('body')),
        ], 201));
    }

    /**
     * 도메인 사유는 그 상태코드로, 그 밖의 예외는 500 으로 돌려준다.
     *
     * @param  callable(): JsonResponse  $action
     */
    private function run(callable $action): JsonResponse
    {
        try {
            return $action();
        } catch (MentoringException $e) {
            return ResponseHelper::error($e->getMessageKey(), $e->status, null, $e->getMessageParams());
        } catch (Throwable $e) {
            Log::error('멘토링 미팅룸 처리 오류', ['type' => get_class($e), 'error' => $e->getMessage()]);

            return ResponseHelper::error('sirsoft-jobfit::messages.mentoring.errors.unavailable', 500);
        }
    }
}
