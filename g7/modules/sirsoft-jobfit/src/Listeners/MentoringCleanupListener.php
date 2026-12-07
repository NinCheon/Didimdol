<?php

namespace Modules\Sirsoft\Jobfit\Listeners;

use App\Contracts\Extension\HookListenerInterface;
use App\Models\User;
use Modules\Sirsoft\Jobfit\Services\MentoringService;

/**
 * 탈퇴·삭제 시 멘토링 미팅룸 기록을 정리한다
 *
 * 멘티였던 방은 지우고, 멘토였던 방은 일정을 비워 다시 조율 상태로 돌린다.
 * 삭제(before_delete)는 사용자 행을 지우는 같은 트랜잭션 안에서 먼저 지워야 외래키에 막히지 않으므로 sync.
 */
class MentoringCleanupListener implements HookListenerInterface
{
    public function __construct(
        private MentoringService $service,
    ) {}

    public static function getSubscribedHooks(): array
    {
        return [
            'core.user.before_withdraw' => ['method' => 'purge', 'priority' => 20, 'sync' => true],
            'core.user.before_delete' => ['method' => 'purge', 'priority' => 20, 'sync' => true],
        ];
    }

    public function handle(...$args): void {}

    public function purge(User $user): void
    {
        $this->service->purgeForUser((int) $user->id);
    }
}
