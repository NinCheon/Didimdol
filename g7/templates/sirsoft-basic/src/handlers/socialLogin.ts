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

const logger = ((window as any).G7Core?.createLogger?.('Handler:SocialLogin')) ?? {
  log: (...args: unknown[]) => console.log('[Handler:SocialLogin]', ...args),
  warn: (...args: unknown[]) => console.warn('[Handler:SocialLogin]', ...args),
  error: (...args: unknown[]) => console.error('[Handler:SocialLogin]', ...args),
};

/** 세션을 여는 요청을 보낼 수 있는 곳 — 이 플러그인의 API 만 */
const ALLOWED_PREFIX = '/api/plugins/sirsoft-social_login/';

const RESULT_KEYS = ['ticket', 'signup', 'linked', 'error', 'provider', 'return'] as const;

export type SocialResult = Partial<Record<(typeof RESULT_KEYS)[number], string>>;

/**
 * 사이트 내부 경로만 허용 (외부 주소·// · 역슬래시는 홈으로)
 */
export function safeReturnPath(value: unknown): string {
  const path = typeof value === 'string' ? value : '';
  if (!path.startsWith('/') || path.startsWith('//') || /[\\\u0000-\u001f]/.test(path) || path.startsWith('/auth/social')) {
    return '/';
  }
  return path;
}

/**
 * 결과 읽기: location.hash → 객체. 읽은 뒤 주소에서 # 를 지운다.
 *
 * @return 결과 (알 수 없는 키는 버린다)
 */
export async function readSocialResultHandler(): Promise<SocialResult> {
  const hash = window.location.hash.replace(/^#/, '');
  const params = new URLSearchParams(hash);
  const result: SocialResult = {};
  for (const key of RESULT_KEYS) {
    const value = params.get(key);
    if (value) {
      result[key] = value;
    }
  }
  result.return = safeReturnPath(result.return);

  if (hash !== '') {
    window.history.replaceState(window.history.state, '', window.location.pathname + window.location.search);
  }

  return result;
}

/**
 * 세션 확정: 플러그인 API 를 호출해 받은 토큰을 저장하고 인증 상태를 세운다.
 *
 * @param action.params.endpoint 이 플러그인 API 경로 (/api/plugins/sirsoft-social_login/…)
 * @param action.params.body 요청 본문
 * @return 응답 data (user · token · token_type)
 * @throws 허용되지 않은 경로, API 오류(응답 그대로 — onError 의 error.message/errors 로 읽힌다)
 */
export async function establishSocialSessionHandler(action: any): Promise<Record<string, any>> {
  const G7Core = (window as any).G7Core;
  const endpoint = String(action?.params?.endpoint ?? '');
  if (!endpoint.startsWith(ALLOWED_PREFIX) || endpoint.includes('..')) {
    throw new Error('establishSocialSession: endpoint not allowed');
  }

  const response = await G7Core.api.post(endpoint, action?.params?.body ?? {});
  const data = response?.data ?? {};
  if (typeof data.token !== 'string' || data.token === '' || !data.user) {
    logger.error('간편 로그인 응답에 토큰이 없습니다.');
    throw new Error('establishSocialSession: token missing');
  }

  G7Core.api.setToken(data.token);
  await G7Core.AuthManager?.getInstance?.()?.checkAuth?.('user');

  return data;
}
