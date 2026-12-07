/**
 * @file didimdol-register-email-check.test.ts
 * @description 회원가입 이메일 중복 확인 회귀 테스트
 *
 * 배경: 코어 가입은 본인 확인(인증번호 메일)을 이메일 중복 검사보다 먼저 요구한다.
 *   그래서 이미 가입된 이메일로도 인증번호 메일이 나가고, 코드를 입력한 뒤에야
 *   "이미 사용 중인 이메일" 이 떴다. 가입 화면은 중복 확인을 먼저 마쳐야 제출할 수 있다.
 */

import { describe, it, expect } from 'vitest';

import form from '../../layouts/partials/auth/_register_form.json';
import ko from '../../lang/partial/ko/auth.json';
import en from '../../lang/partial/en/auth.json';

type Node = { name?: string; text?: string; if?: string; props?: Record<string, any>; actions?: any[]; children?: Node[] };

function walk(n: any, visit: (n: Node) => void): void {
  if (Array.isArray(n)) return n.forEach((c) => walk(c, visit));
  if (!n || typeof n !== 'object') return;
  visit(n);
  Object.values(n).forEach((v) => typeof v === 'object' && walk(v, visit));
}

const byTestId = (id: string): Node | undefined => {
  let found: Node | undefined;
  walk(form, (n) => { if (n.props?.['data-testid'] === id) found = n; });
  return found;
};

describe('회원가입 이메일 중복 확인', () => {
  it('중복 확인 버튼은 폼 제출이 아니고, 모듈의 확인 주소로 입력값을 보낸다', () => {
    const btn = byTestId('register-email-check');
    expect(btn?.props?.type).toBe('button');
    const api = JSON.stringify(btn?.actions);
    expect(api).toContain('/api/modules/sirsoft-jobfit/auth/email-availability');
    expect(api).toContain("(_local.registerForm?.email ?? '').trim()");
    // 결과는 응답만으로 저장한다 (onSuccess 안에서 방금 쓴 상태를 다시 읽지 않는다)
    expect(api).toContain('response.data?.email');
    expect(api).toContain('response.data?.available === true');
  });

  it('제출 버튼은 지금 입력란의 이메일이 「사용 가능」으로 확인됐을 때만 열린다', () => {
    let submit: Node | undefined;
    walk(form, (n) => { if (n.name === 'Button' && n.props?.type === 'submit') submit = n; });
    const disabled = String(submit?.props?.disabled);
    expect(disabled).toContain("_local.emailCheck?.email === (_local.registerForm?.email ?? '').trim()");
    expect(disabled).toContain('_local.emailCheck?.available === true');
  });

  it('확인 결과 문구는 확인한 이메일과 입력란이 같을 때만 보이고, ko·en 문구가 있다', () => {
    for (const id of ['register-email-available', 'register-email-taken']) {
      expect(byTestId(id)?.if).toContain("_local.emailCheck?.email === (_local.registerForm?.email ?? '').trim()");
    }
    for (const dict of [ko, en] as any[]) {
      for (const k of ['button', 'checking', 'available', 'taken', 'required']) {
        expect(dict.register.email_check[k]).toBeTruthy();
      }
    }
  });
});

describe('회원가입 성공 후', () => {
  it('가입 응답의 토큰으로 바로 로그인하고 환영 안내와 함께 홈으로 간다', () => {
    const api = (form as any).actions[0].actions.find((a: any) => a.handler === 'apiCall');
    const [done, adopt] = api.onSuccess;
    // 로그인 상태가 되는 순간 「이미 로그인됨」 안내가 겹쳐 뜨지 않게
    expect(done.params.isLoginAction).toBe(true);
    expect(adopt.handler).toBe('sirsoft-basic.adoptRegisteredSession');
    expect(adopt.params.token).toBe("{{response.data?.token ?? ''}}");
    expect(adopt.onSuccess.map((a: any) => a.handler)).toEqual(['setState', 'toast', 'navigate']);
    expect(adopt.onSuccess[1].params.message).toBe('$t:auth.register.welcome');
    expect(adopt.onSuccess[2].params.path).toBe('/');
    // 자동 로그인이 안 되면 가입은 끝났다고 알리고 로그인 화면으로
    expect(adopt.onError.map((a: any) => a.handler)).toEqual(['toast', 'navigate']);
    expect(adopt.onError[0].params.message).toBe('$t:auth.register.done_please_login');
    for (const dict of [ko, en] as any[]) {
      expect(dict.register.welcome).toBeTruthy();
      expect(dict.register.done_please_login).toBeTruthy();
    }
  });
});
