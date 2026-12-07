/**
 * 회원가입 직후 자동 로그인
 *
 * 코어 가입 API(POST /api/auth/register)는 성공 시 로그인 토큰을 함께 돌려준다(data.token).
 * 예전 화면은 그 토큰을 버리고 로그인 화면으로 보내, 가입이 됐는지조차 알기 어려웠다.
 * 이 핸들러가 그 토큰으로 세션을 세운다 — 일반 로그인·간편 로그인과 같은 코어 공개 API
 * (G7Core.api.setToken → AuthManager.checkAuth('user'))만 쓴다.
 */
/**
 * 가입 응답의 토큰으로 로그인 상태를 세웁니다.
 *
 * @param action.params.token 가입 응답의 토큰 (response.data.token)
 * @return { user } 인증된 사용자 (onSuccess 에서 response.user 로 읽는다)
 * @throws 토큰이 없거나 인증 확인에 실패하면 — onError 가 로그인 화면 안내로 이어 간다
 */
export declare function adoptRegisteredSessionHandler(action: any): Promise<{
    user: unknown;
}>;
