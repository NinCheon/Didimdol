<?php

namespace Modules\Sirsoft\Jobfit\Http\Controllers\Auth;

use App\Http\Controllers\Api\Base\PublicBaseController;
use Illuminate\Http\JsonResponse;
use Modules\Sirsoft\Jobfit\Http\Requests\EmailAvailabilityRequest;
use Modules\Sirsoft\Jobfit\Services\EmailAvailabilityService;

/**
 * 회원가입 이메일 중복 확인 (공개)
 */
class EmailAvailabilityController extends PublicBaseController
{
    public function __construct(
        private EmailAvailabilityService $service,
    ) {
        parent::__construct();
    }

    /**
     * 이메일을 가입에 쓸 수 있는지 알려 줍니다. 확인한 이메일을 그대로 돌려줘
     * 화면이 "지금 입력란의 값이 확인한 값인가" 를 응답만으로 판정할 수 있게 한다.
     */
    public function check(EmailAvailabilityRequest $request): JsonResponse
    {
        $email = (string) $request->validated('email');
        $available = $this->service->isAvailable($email);

        return $this->success(
            $available ? 'sirsoft-jobfit::messages.email_check.available' : 'sirsoft-jobfit::messages.email_check.taken',
            ['email' => $email, 'available' => $available],
        );
    }
}
