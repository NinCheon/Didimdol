<?php

namespace Modules\Sirsoft\Jobfit\Listeners;

use App\Contracts\Extension\HookListenerInterface;
use App\Models\User;
use Modules\Sirsoft\Jobfit\Services\PortfolioService;

/**
 * 탈퇴·삭제 시 포트폴리오 정리 결과를 지운다
 *
 * 정리 결과는 이력서급 개인정보다 — 탈퇴하면 바로 지운다(처리방침과 같은 약속).
 * 삭제(before_delete)는 사용자 행을 지우는 같은 트랜잭션 안에서 먼저 지워야 외래키에 막히지 않으므로 sync.
 */
class PortfolioCleanupListener implements HookListenerInterface
{
    public function __construct(
        private PortfolioService $service,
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
        $this->service->delete((int) $user->id);
    }
}
