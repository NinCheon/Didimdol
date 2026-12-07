<?php

namespace Modules\Sirsoft\Jobfit\Services;

use App\Contracts\Repositories\UserRepositoryInterface;

/**
 * 회원가입 전 이메일 중복 확인
 *
 * 코어 가입 요청은 본인 확인(인증번호 메일)을 이메일 중복 검사보다 먼저 요구한다 —
 * 그래서 이미 가입된 이메일로도 인증번호 메일이 나간 뒤에야 "이미 사용 중" 을 알 수 있었다.
 * 가입 화면이 이 확인을 먼저 거치게 해 그 순서를 바로잡는다.
 *
 * 판정은 코어 가입 검증(RegisterRequest 의 Rule::unique(User))과 같은 기준이어야 한다 —
 * 같은 email 컬럼을 같은 DB 비교(대소문자 구분 없는 콜레이션)로 본다. 탈퇴 회원은 이메일에
 * 접미사가 붙어 남으므로 원래 주소는 다시 쓸 수 있다.
 */
class EmailAvailabilityService
{
    public function __construct(
        private UserRepositoryInterface $users,
    ) {}

    /**
     * 가입에 쓸 수 있는 이메일인지 반환합니다.
     *
     * @param  string  $email  확인할 이메일 (검증·trim 된 값)
     * @return bool 아직 가입되지 않았으면 true
     */
    public function isAvailable(string $email): bool
    {
        return $this->users->findByEmail($email) === null;
    }
}
