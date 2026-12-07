// @vitest-environment jsdom
/**
 * 간편 로그인 결과 화면 핸들러
 *
 * 1. readSocialResult — # 뒤 값을 읽고 주소에서 지운다, 외부 return 은 홈으로
 * 2. establishSocialSession — 이 플러그인 API 만 호출하고, 토큰 저장 + 인증 상태 확인을 한다
 */
import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest';
import { readSocialResultHandler, establishSocialSessionHandler, safeReturnPath } from '../socialLogin';

describe('socialLogin handlers', () => {
  let post: ReturnType<typeof vi.fn>;
  let setToken: ReturnType<typeof vi.fn>;
  let checkAuth: ReturnType<typeof vi.fn>;

  beforeEach(() => {
    post = vi.fn();
    setToken = vi.fn();
    checkAuth = vi.fn().mockResolvedValue(true);
    (window as any).G7Core = {
      api: { post, setToken },
      AuthManager: { getInstance: () => ({ checkAuth }) },
    };
  });

  afterEach(() => {
    delete (window as any).G7Core;
    window.history.replaceState(null, '', '/');
  });

  it('# 뒤 결과를 읽고 주소에서 지운다', async () => {
    window.history.replaceState(null, '', '/auth/social#ticket=abc&return=%2Fjobfit&evil=1');
    const result = await readSocialResultHandler();
    expect(result).toEqual({ ticket: 'abc', return: '/jobfit' });
    expect(window.location.hash).toBe('');
    expect(window.location.pathname).toBe('/auth/social');
  });

  it('외부 주소·// · 역슬래시 return 은 홈으로 바꾼다', () => {
    for (const bad of ['https://evil.com', '//evil.com', '/\\evil.com', 'javascript:alert(1)', '/auth/social#x', undefined]) {
      expect(safeReturnPath(bad)).toBe('/');
    }
    expect(safeReturnPath('/jobs?field=it')).toBe('/jobs?field=it');
  });

  it('플러그인 API 가 아닌 곳으로는 요청하지 않는다', async () => {
    await expect(establishSocialSessionHandler({ params: { endpoint: '/api/auth/login', body: {} } })).rejects.toThrow();
    await expect(establishSocialSessionHandler({ params: { endpoint: '/api/plugins/sirsoft-social_login/../../auth/x' } })).rejects.toThrow();
    expect(post).not.toHaveBeenCalled();
  });

  it('토큰을 저장하고 인증 상태를 다시 확인한 뒤 응답을 돌려준다', async () => {
    post.mockResolvedValue({ success: true, data: { token: 't-1', token_type: 'Bearer', user: { uuid: 'u1' } } });
    const data = await establishSocialSessionHandler({
      params: { endpoint: '/api/plugins/sirsoft-social_login/session', body: { ticket: 'abc' } },
    });
    expect(post).toHaveBeenCalledWith('/api/plugins/sirsoft-social_login/session', { ticket: 'abc' });
    expect(setToken).toHaveBeenCalledWith('t-1');
    expect(checkAuth).toHaveBeenCalledWith('user');
    expect(data.user).toEqual({ uuid: 'u1' });
  });

  it('응답에 토큰이 없으면 저장하지 않고 실패한다', async () => {
    post.mockResolvedValue({ success: true, data: { user: { uuid: 'u1' } } });
    await expect(establishSocialSessionHandler({ params: { endpoint: '/api/plugins/sirsoft-social_login/session' } })).rejects.toThrow();
    expect(setToken).not.toHaveBeenCalled();
  });
});
