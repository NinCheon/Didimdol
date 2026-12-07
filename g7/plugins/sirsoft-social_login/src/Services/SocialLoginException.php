<?php

namespace Plugins\Sirsoft\SocialLogin\Services;

use RuntimeException;

/**
 * 간편 로그인 흐름의 도메인 실패
 *
 * errorCode 는 화면(/auth/social)이 안내 문구를 고르는 키다. 원문 예외 메시지는 사용자에게 보내지 않는다.
 */
class SocialLoginException extends RuntimeException
{
    /** 화면이 아는 실패 코드 */
    public const CODES = [
        'disabled',            // 제공자 사용 안 함 또는 키 미설정
        'denied',              // 사용자가 동의 화면에서 취소
        'state_invalid',       // 위조·만료된 요청 (state 불일치)
        'provider_error',      // 제공자와 통신 실패
        'email_exists',        // 확인된 이메일이 이미 다른 계정에 가입되어 있음
        'already_linked',      // 이 간편 계정이 이미 다른 회원에 연결됨
        'provider_linked',     // 이 회원에 이미 같은 제공자 계정이 연결됨
        'ticket_invalid',      // 확인값 만료·재사용
        'account_inactive',    // 비활성·차단·탈퇴·인증 대기 계정
        'account_locked',      // 로그인 잠금 계정
        'two_factor_required', // 2단계 인증 사이트 — 간편 로그인으로는 열 수 없음
        'last_login_method',   // 마지막 로그인 수단은 해제할 수 없음
    ];

    public function __construct(
        public readonly string $errorCode,
        public readonly int $status = 422,
    ) {
        parent::__construct('sirsoft-social_login::messages.errors.'.$errorCode);
    }

    /**
     * 응답 메시지 번역 키.
     */
    public function getMessageKey(): string
    {
        return 'sirsoft-social_login::messages.errors.'.$this->errorCode;
    }
}
