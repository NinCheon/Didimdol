<?php

namespace Plugins\Sirsoft\SocialLogin\Http\Controllers\Api;

use App\Http\Controllers\Api\Base\AuthBaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Plugins\Sirsoft\SocialLogin\Enums\SocialProvider;
use Plugins\Sirsoft\SocialLogin\Services\SocialLoginException;
use Plugins\Sirsoft\SocialLogin\Services\SocialLoginService;

/**
 * 마이페이지 — 내 간편 로그인 연결 (로그인한 본인만)
 */
class SocialAccountController extends AuthBaseController
{
    public function __construct(
        private SocialLoginService $service,
    ) {
        parent::__construct();
    }

    /**
     * 연결 현황.
     */
    public function index(Request $request): JsonResponse
    {
        return $this->success('common.success', $this->service->accountsFor($request->user()));
    }

    /**
     * 연결 시작 — 이동할 주소를 돌려준다 (화면은 그 주소로 페이지 전체 이동).
     */
    public function link(Request $request, string $provider): JsonResponse
    {
        try {
            $url = $this->service->startLink($request->user(), SocialProvider::from($provider));
        } catch (SocialLoginException $e) {
            return $this->error($e->getMessageKey(), $e->status, ['code' => $e->errorCode]);
        }

        return $this->success('common.success', ['url' => $url]);
    }

    /**
     * 연결 해제.
     */
    public function destroy(Request $request, string $provider): JsonResponse
    {
        try {
            $removed = $this->service->unlink($request->user(), SocialProvider::from($provider));
        } catch (SocialLoginException $e) {
            return $this->error($e->getMessageKey(), $e->status, ['code' => $e->errorCode]);
        }

        return $removed
            ? $this->success('sirsoft-social_login::messages.unlinked')
            : $this->notFound('sirsoft-social_login::messages.errors.not_linked');
    }
}
