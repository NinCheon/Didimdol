/**
 * @file didimdol-settings.test.ts
 * @description 환경설정 화면(/mypage/settings)과 마이페이지 내 정보 정리 구조 회귀 테스트
 *
 * 1. 환경설정 — 연락처 · 서명·자기소개 · 게시판 알림 · 간편 로그인 연결(확장점) · 회원 탈퇴, 탈퇴 모달 연결
 * 2. 내 정보 — 위 카드와 위치 정보가 빠지고 프로필·포트폴리오만 남는다 (탈퇴 모달도 환경설정으로 옮겨감)
 * 3. 회원정보 수정 — 위치 정보 카드가 빠진다
 * 4. 전체 메뉴(데스크톱·모바일) 맨 아래 ⚙ 환경설정 — 로그인했을 때만
 * 5. 간편 로그인 카드 — 플러그인은 확장점으로 환경설정에 주입하고, 템플릿은 프로필 카드를 숨긴다
 */
import { describe, it, expect } from 'vitest';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';

import settings from '../../layouts/mypage/settings.json';
import profile from '../../layouts/mypage/profile.json';
import view from '../../layouts/partials/mypage/profile/_view.json';
import edit from '../../layouts/partials/mypage/profile/_edit.json';
import base from '../../layouts/_user_base.json';
import routes from '../../routes.json';
import ko from '../../lang/partial/ko/didimdol.json';
import en from '../../lang/partial/en/didimdol.json';
import override from '../../extensions/sirsoft-social_login/social-mypage-accounts.json';

type Node = { id?: string; comment?: string; name?: string; type?: string; if?: string; props?: Record<string, any>; actions?: any[]; children?: Node[] };
const walk = (n: any, visit: (n: Node) => void): void => {
  if (Array.isArray(n)) return n.forEach((c) => walk(c, visit));
  if (!n || typeof n !== 'object') return;
  visit(n);
  Object.values(n).forEach((v) => typeof v === 'object' && walk(v, visit));
};
const collect = (root: any, pred: (n: Node) => boolean): Node[] => {
  const out: Node[] = [];
  walk(root, (n) => { if (pred(n)) out.push(n); });
  return out;
};
const text = (o: unknown) => JSON.stringify(o);

describe('환경설정 화면', () => {
  it('로그인 전용 라우트 /mypage/settings 가 환경설정 레이아웃을 쓴다', () => {
    const route = (routes as any).routes.find((r: any) => r.path === '/mypage/settings');
    expect(route).toMatchObject({ layout: 'mypage/settings', auth_required: true });
  });

  it('연락처 · 서명·자기소개 · 게시판 알림 · 간편 로그인(확장점) · 회원 탈퇴 순서로 담는다', () => {
    const content = collect(settings, (n) => n.props?.['data-testid'] === 'settings-content')[0];
    const order = (content.children ?? []).map((c) => c.id ?? c.comment ?? c.name ?? '');
    expect(order[1]).toContain('연락처 정보');
    expect(order[2]).toBe('profile_view_bio_card');
    expect(order[3]).toContain('게시판 알림');
    expect(order[4]).toBe('settings_accounts_slot');
    expect(order[5]).toContain('회원 탈퇴');
    const slot = content.children![4];
    expect(slot).toMatchObject({ type: 'extension_point', name: 'user_settings_accounts' });
  });

  it('사용자 데이터를 불러오고, 탈퇴 버튼이 여는 모달을 이 화면이 갖는다', () => {
    expect((settings as any).data_sources.find((d: any) => d.id === 'user')).toMatchObject({ endpoint: '/api/me', auth_required: true });
    expect(text((settings as any).modals)).toContain('_modal_withdraw.json');
    expect(text(settings)).toContain('"target":"withdrawModal"');
  });

  it('회원정보 수정 버튼은 수정 화면으로 간다', () => {
    const btn = collect(settings, (n) => n.props?.['data-testid'] === 'settings-edit-profile')[0];
    expect(btn.actions![0].params.path).toBe('/mypage/profile/edit');
  });

  it('문구 키가 ko·en 양쪽에 있다', () => {
    for (const k of ['title', 'desc', 'edit_profile']) {
      expect((ko as any).settings[k]).toBeTruthy();
      expect((en as any).settings[k]).toBeTruthy();
    }
  });
});

describe('마이페이지 내 정보 · 회원정보 수정 정리', () => {
  it('내 정보에는 연락처·위치·서명·게시판 알림·회원 탈퇴가 없다', () => {
    const t = text(view);
    for (const gone of ['연락처 정보', '위치 정보', 'profile_view_bio_card', '게시판 알림 설정', '회원 탈퇴 섹션', 'withdrawModal']) {
      expect(t, gone).not.toContain(gone);
    }
    expect(t).toContain('profile_view_portfolio_card');
    expect((profile as any).modals).toEqual([]);
  });

  it('회원정보 수정에는 위치 정보 카드가 없고 연락처는 한 칸 전체 폭이다', () => {
    const t = text(edit);
    expect(t).not.toContain('"comment":"위치 정보 카드"');
    expect(t).not.toContain('mypage.profile.location');
    const wrap = collect(edit, (n) => (n.comment ?? '').startsWith('연락처 정보 카드 (위치 정보 카드는'))[0];
    expect(wrap.props?.className).toBe('grid grid-cols-1 gap-6');
  });
});

describe('전체 메뉴 ⚙ 환경설정', () => {
  for (const [panelId, btnId] of [['didimdol-menu-panel', 'didimdol-menu-settings'], ['didimdol-m-menu-panel', 'didimdol-m-menu-settings']]) {
    it(`${panelId} 의 맨 아래에 있고 로그인했을 때만 보인다`, () => {
      const panel = collect(base, (n) => n.props?.['data-testid'] === panelId)[0];
      const last = panel.children![panel.children!.length - 1];
      expect(last.props?.['data-testid']).toBe(btnId);
      expect(last.if).toBe('{{!!_global.currentUser?.uuid}}');
      const acts = last.actions![0].actions;
      expect(acts[0].params).toMatchObject({ target: 'global', didimdolMenuOpen: false });
      expect(acts[1].params.path).toBe('/mypage/settings');
      expect(collect(last, (n) => n.name === 'Icon')[0].props?.name).toBe('settings');
    });
  }
});

describe('간편 로그인 연결 카드 위치', () => {
  it('템플릿은 마이페이지 프로필의 카드를 숨기고 계정 목록도 불러오지 않는다', () => {
    expect((override as any).target_layout).toBe('mypage/profile');
    expect((override as any).data_sources).toBeUndefined();
    expect((override as any).injections[0].components[0]).toMatchObject({ id: 'social_accounts_card', if: '{{false}}' });
  });

  it('플러그인은 같은 카드를 user_settings_accounts 확장점에 주입한다', () => {
    const ext = JSON.parse(readFileSync(resolve(__dirname, '../../../../../plugins/_bundled/sirsoft-social_login/resources/extensions/social-settings-accounts.json'), 'utf-8'));
    expect(ext.extension_point).toBe('user_settings_accounts');
    expect(ext.data_sources[0].id).toBe('socialAccounts');
    expect(ext.components[0].id).toBe('social_accounts_card');
  });
});
