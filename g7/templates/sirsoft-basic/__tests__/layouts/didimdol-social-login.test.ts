/**
 * @file didimdol-social-login.test.ts
 * @description 간편 로그인(sirsoft-social_login 플러그인) ↔ 템플릿 화면 계약
 *
 * 플러그인 버튼은 layout_extensions 로 템플릿 화면의 id 자리에 끼워진다. 그 id 가 사라지면 오류 없이
 * 버튼만 사라지므로, 자리 id · 결과 화면 · 문구 키를 함께 잠근다.
 */
import { describe, it, expect } from 'vitest';
import { readFileSync, readdirSync } from 'node:fs';
import { resolve } from 'node:path';

import routes from '../../routes.json';
import social from '../../layouts/auth/social.json';
import ko from '../../lang/partial/ko/social.json';
import en from '../../lang/partial/en/social.json';

const ROOT = resolve(__dirname, '../..');
const PLUGIN = resolve(ROOT, '../../../plugins/_bundled/sirsoft-social_login');
const read = (p: string) => readFileSync(p, 'utf-8');
const json = (p: string) => JSON.parse(read(p));

const collect = (node: any, pick: (n: any) => void) => {
  if (Array.isArray(node)) node.forEach((n) => collect(n, pick));
  else if (node && typeof node === 'object') {
    pick(node);
    Object.values(node).forEach((v) => collect(v, pick));
  }
};
const keysOf = (text: string, prefix: string) => [...text.matchAll(new RegExp(`\\$t:${prefix.replace('.', '\\.')}\\.([a-z0-9_.]+)`, 'g'))].map((m) => m[1]);
const has = (obj: any, path: string) => path.split('.').reduce((o, k) => (o && typeof o === 'object' ? o[k] : undefined), obj) !== undefined;

describe('간편 로그인 화면 계약', () => {
  it('로그인 화면에 쇼핑(비회원 결제·주문 조회) 안내가 없다', () => {
    expect(read(resolve(ROOT, 'layouts/auth/login.json'))).not.toMatch(/guest_order|guest_checkout|shopBase/);
  });

  it('회원가입은 가입 방법 고르기 → (이메일이면) 가입 양식 두 단계다', () => {
    const reg = json(resolve(ROOT, 'layouts/auth/register.json'));
    let choose: any;
    let email: any;
    collect(reg, (n) => {
      if (n.id === 'register_choose') choose = n;
      if (n.id === 'register_email_step') email = n;
    });
    expect(choose?.if).toBe("{{_local.registerMode !== 'email'}}");
    expect(email?.if).toBe("{{_local.registerMode === 'email'}}");
    // 간편 가입 버튼 자리는 선택 화면 안, 이메일 양식(partial)은 2단계 안
    expect(JSON.stringify(choose)).toContain('register_social_area');
    expect(JSON.stringify(email)).toContain('partials/auth/_register_form.json');
    expect(JSON.stringify(choose)).not.toContain('_register_form');
    // 본인인증을 마치고 돌아오면(verification_token) 바로 이메일 양식
    expect(JSON.stringify(reg.init_actions)).toContain("query.verification_token || query.mode === 'email' ? 'email' : 'choose'");
  });

  it('가입 이메일 인증을 켠 사이트에서는 간편 가입도 코어 본인인증 토큰을 받아야 제출된다', () => {
    const text = JSON.stringify(social);
    expect(text).toContain('/api/identity/challenges');
    expect(text).toContain('"purpose":"signup"');
    let submit: any;
    collect(social, (n) => { if (n.props?.['data-testid'] === 'social-signup-submit') submit = n; });
    expect(submit.props.disabled).toContain('email_verification_required');
    expect(submit.props.disabled).toContain('_local.verificationToken');
    expect(text).toContain('verification_token: _local.verificationToken');
  });

  it('간편 가입 양식은 닉네임을 미리 채우고, 프로필 사진은 본인이 고를 때만 쓴다', () => {
    const text = JSON.stringify(social);
    expect(text).toContain('"nickname":"{{response.data?.nickname ?? \'\'}}"');
    expect(text).toContain('social-avatar-preview');
    expect(text).toContain("use_avatar: !!_local.socialPreview?.avatar_url && _local.useAvatar !== false");
  });

  it('회원 유형(일반·멘토)을 가입 방법 고르기에서 정하고, 이메일 가입·간편 가입 모두로 넘긴다', () => {
    const reg = read(resolve(ROOT, 'layouts/auth/register.json'));
    expect(reg).toContain('register-member-type');
    expect(reg).toContain(`"registerForm.member_type": "{{_local.memberType ?? 'user'}}"`);
    const buttons = read(resolve(PLUGIN, 'resources/extensions/social-register-buttons.json'));
    expect(buttons).toContain(`"member_type": "{{_local.memberType ?? 'user'}}"`);
    expect(JSON.stringify(social)).toContain("response.data?.member_type ?? 'user'");
  });

  it('결과 화면 경로가 등록되어 있다', () => {
    expect((routes as any).routes.find((r: any) => r.path === '/auth/social')?.layout).toBe('auth/social');
  });

  it('플러그인 조각이 끼울 자리 id 가 대상 화면에 있다', () => {
    for (const file of readdirSync(resolve(PLUGIN, 'resources/extensions'))) {
      const ext = json(resolve(PLUGIN, 'resources/extensions', file));
      if (ext.extension_point) {
        // 확장점 방식 — 그 이름의 extension_point 노드가 이 템플릿 어느 레이아웃에 있어야 한다
        const layouts = ['mypage/settings.json'].map((f) => read(resolve(ROOT, 'layouts', f))).join('');
        expect(layouts, `${file} → ${ext.extension_point}`).toContain(`"name": "${ext.extension_point}"`);
        continue;
      }
      const target = read(resolve(ROOT, 'layouts', `${ext.target_layout}.json`))
        + readdirSync(resolve(ROOT, 'layouts/partials/mypage/profile')).map((f) => read(resolve(ROOT, 'layouts/partials/mypage/profile', f))).join('');
      for (const inj of ext.injections) {
        expect(target, `${file} → ${inj.target_id}`).toContain(`"id": "${inj.target_id}"`);
      }
    }
  });

  it('결과 화면은 이 플러그인 API 로만 세션을 열고, 결과는 # 에서 읽는다', () => {
    const sessions: any[] = [];
    let readsHash = false;
    collect(social, (n) => {
      if (n.handler === 'sirsoft-basic.establishSocialSession') sessions.push(n);
      if (n.handler === 'sirsoft-basic.readSocialResult') readsHash = true;
    });
    expect(readsHash).toBe(true);
    expect(sessions.length).toBe(2);
    for (const s of sessions) expect(s.params.endpoint.startsWith('/api/plugins/sirsoft-social_login/')).toBe(true);
    // 결과 값을 query 로 받지 않는다 (서버 기록·Referer 에 남는다)
    expect(JSON.stringify(social)).not.toMatch(/query\.(ticket|signup)/);
  });

  it('문구 키가 ko·en 에 모두 있다 (템플릿 social.* · 플러그인 sirsoft-social_login.*)', () => {
    const text = JSON.stringify(social);
    for (const key of keysOf(text, 'social')) {
      expect(has(ko, key), `ko social.${key}`).toBe(true);
      expect(has(en, key), `en social.${key}`).toBe(true);
    }
    const pko = json(resolve(PLUGIN, 'resources/lang/ko.json'));
    const pen = json(resolve(PLUGIN, 'resources/lang/en.json'));
    const pluginText = text + readdirSync(resolve(PLUGIN, 'resources/extensions')).map((f) => read(resolve(PLUGIN, 'resources/extensions', f))).join('')
      + read(resolve(PLUGIN, 'resources/layouts/admin/plugin_settings.json'));
    for (const key of keysOf(pluginText, 'sirsoft-social_login')) {
      expect(has(pko, key), `ko sirsoft-social_login.${key}`).toBe(true);
      expect(has(pen, key), `en sirsoft-social_login.${key}`).toBe(true);
    }
  });
});
