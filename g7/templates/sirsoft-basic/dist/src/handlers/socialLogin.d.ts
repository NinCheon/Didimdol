/**
 * 간편 로그인(sirsoft-social_login 플러그인) 결과 화면 핸들러
 *
 * 플러그인 콜백은 결과를 /auth/social#ticket=…(또는 signup= / linked= / error=) 로 보낸다.
 * 주소의 # 뒤는 서버로 전송되지 않아 접속 기록·Referer 에 남지 않는다. 레이아웃 표현식은 hash 를
 * 읽지 못하므로 이 핸들러가 읽고, 읽자마자 주소에서 지운다(뒤로 가기·새로고침으로 재사용되지 않게).
 *
 * 세션 확정은 코어 공개 API 만 쓴다 — 토큰 저장(G7Core.api.setToken) 후 AuthManager.checkAuth('user') 가
 * /api/auth/user 로 사용자를 다시 받아 인증 상태를 세운다(일반 로그인과 같은 상태가 된다).
 */
declare const RESULT_KEYS: readonly ["ticket", "signup", "linked", "error", "provider", "return"];
export type SocialResult = Partial<Record<(typeof RESULT_KEYS)[number], string>>;
/**
 * 사이트 내부 경로만 허용 (외부 주소·// · 역슬래시는 홈으로)
 */
export declare function safeReturnPath(value: unknown): string;
/**
 * 결과 읽기: location.hash → 객체. 읽은 뒤 주소에서 # 를 지운다.
 *
 * @return 결과 (알 수 없는 키는 버린다)
 */
export declare function readSocialResultHandler(): Promise<SocialResult>;
/**
 * 세션 확정: 플러그인 API 를 호출해 받은 토큰을 저장하고 인증 상태를 세운다.
 *
 * @param action.params.endpoint 이 플러그인 API 경로 (/api/plugins/sirsoft-social_login/…)
 * @param action.params.body 요청 본문
 * @return 응답 data (user · token · token_type)
 * @throws 허용되지 않은 경로, API 오류(응답 그대로 — onError 의 error.message/errors 로 읽힌다)
 */
export declare function establishSocialSessionHandler(action: any): Promise<Record<string, any>>;
export {};
