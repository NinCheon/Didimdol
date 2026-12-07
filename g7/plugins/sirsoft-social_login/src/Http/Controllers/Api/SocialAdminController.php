<?php

namespace Plugins\Sirsoft\SocialLogin\Http\Controllers\Api;

use App\Http\Controllers\Api\Base\AdminBaseController;
use Illuminate\Http\JsonResponse;
use Plugins\Sirsoft\SocialLogin\Services\SocialCredentials;

/**
 * 관리자 설정 화면 — 제공자별 준비 상태 (키 값은 내보내지 않는다)
 */
class SocialAdminController extends AdminBaseController
{
    public function __construct(
        private SocialCredentials $credentials,
    ) {
        parent::__construct();
    }

    /**
     * 사용 여부 · 키 준비 여부 · 키 출처(settings/env) · 콘솔에 등록할 Redirect URI.
     */
    public function status(): JsonResponse
    {
        return $this->success('common.success', $this->credentials->status());
    }
}
