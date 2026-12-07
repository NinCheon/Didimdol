// @vitest-environment jsdom
/**
 * 회원가입 직후 자동 로그인 핸들러
 *
 * 배경: 가입 API 가 돌려주는 토큰을 버리고 로그인 화면으로만 보내, 가입이 됐는지조차 알 수 없었다.
 */
import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest';
import { adoptRegisteredSessionHandler } from '../registerSession';

describe('adoptRegisteredSession', () => {
  let setToken: ReturnType<typeof vi.fn>;
  let checkAuth: ReturnType<typeof vi.fn>;
  const user = { uuid: 'u-1', name: '테스트' };

  beforeEach(() => {
    setToken = vi.fn();
    checkAuth = vi.fn().mockResolvedValue(true);
    (window as any).G7Core = { api: { setToken }, AuthManager: { getInstance: () => ({ checkAuth, getUser: () => user }) } };
  });

  afterEach(() => {
    delete (window as any).G7Core;
  });

  it('가입 응답의 토큰을 저장하고 인증 상태를 확인한 뒤 사용자를 돌려준다', async () => {
    await expect(adoptRegisteredSessionHandler({ params: { token: 'abc|token' } })).resolves.toEqual({ user });
    expect(setToken).toHaveBeenCalledWith('abc|token');
    expect(checkAuth).toHaveBeenCalledWith('user');
  });

  it.each(['', '   ', 'undefined', 'null', undefined, 123])('토큰이 없거나 문자열이 아니면(%s) 저장하지 않고 실패한다', async (token) => {
    await expect(adoptRegisteredSessionHandler({ params: { token } })).rejects.toThrow('token missing');
    expect(setToken).not.toHaveBeenCalled();
  });

  it('인증 확인에 실패하면 실패로 돌려 로그인 화면 안내로 이어 가게 한다', async () => {
    checkAuth.mockResolvedValue(false);
    await expect(adoptRegisteredSessionHandler({ params: { token: 't' } })).rejects.toThrow('auth check failed');
  });
});
