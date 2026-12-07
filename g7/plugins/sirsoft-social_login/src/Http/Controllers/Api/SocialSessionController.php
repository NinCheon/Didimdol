<?php

namespace Plugins\Sirsoft\SocialLogin\Http\Controllers\Api;

use App\Http\Controllers\Api\Base\PublicBaseController;
use App\Http\Resources\UserResource;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Plugins\Sirsoft\SocialLogin\Http\Requests\SocialSignupRequest;
use Plugins\Sirsoft\SocialLogin\Http\Requests\TicketRequest;
use Plugins\Sirsoft\SocialLogin\Services\SocialLoginException;
use Plugins\Sirsoft\SocialLogin\Services\SocialLoginService;

/**
 * 간편 로그인 결과 화면(/auth/social)이 부르는 API — 로그인 교환 · 가입
 *
 * 응답 형태는 코어 로그인(/api/auth/login)과 같다: data.user(UserResource) · data.token · data.token_type.
 */
class SocialSessionController extends PublicBaseController
{
    public function __construct(
        private SocialLoginService $service,
    ) {
        parent::__construct();
    }

    /**
     * 로그인 확인값 → 토큰.
     */
    public function exchange(TicketRequest $request): JsonResponse
    {
        try {
            $data = $this->service->exchange($request->validated()['ticket']);
        } catch (SocialLoginException $e) {
            return $this->error($e->getMessageKey(), $e->status, ['code' => $e->errorCode]);
        }
        $data['user'] = new UserResource($data['user']);

        return $this->success('auth.login_success', $data);
    }

    /**
     * 가입 양식 미리 채우기.
     */
    public function preview(TicketRequest $request): JsonResponse
    {
        try {
            return $this->success('common.success', $this->service->signupPreview($request->validated()['ticket']));
        } catch (SocialLoginException $e) {
            return $this->error($e->getMessageKey(), $e->status, ['code' => $e->errorCode]);
        }
    }

    /**
     * 간편 가입 → 토큰.
     */
    public function signup(SocialSignupRequest $request): JsonResponse
    {
        try {
            $data = $this->service->signup($request->validated());
        } catch (SocialLoginException $e) {
            return $this->error($e->getMessageKey(), $e->status, ['code' => $e->errorCode]);
        } catch (ValidationException $e) {
            // 가입 훅이 던진 검증 실패
            return $this->validationError($e->errors(), 'auth.register_failed');
        } catch (AuthorizationException $e) {
            // 가입 이메일 인증 정책 — 토큰 없음·만료·다른 이메일 (코어 AssertIdentityVerifiedBeforeRegister 의 번역된 사유)
            return $this->error('sirsoft-social_login::messages.errors.email_verification', 403, ['code' => 'email_verification', 'reason' => $e->getMessage()]);
        }
        $data['user'] = new UserResource($data['user']);

        return $this->success('auth.register_success', $data, 201);
    }
}
