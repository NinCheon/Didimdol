/**
 * @file didimdol-home-structure.test.ts
 * @description 디딤돌 홈·헤더·전체 메뉴·푸터 레이아웃 구조 회귀 테스트
 *
 * 배경: Figma「토닥토닥협동조합」디자인을 옮기면서 홈 구역을 `Section` 으로 감쌌는데,
 *   `Section` 은 components.json 에 선언되지 않아 SPA 화면에서 다섯 구역이 통째로
 *   사라졌다 (SEO 렌더에서는 보여서 놓치기 쉽다). 오류도 콘솔 경고도 남지 않는다.
 *
 * 검증 항목:
 * 1. 디딤돌 노드가 쓰는 모든 basic/composite 컴포넌트가 components.json 에 선언되어 있다
 * 2. 레이아웃이 쓰는 $t:didimdol.* 키가 ko·en 양쪽에 존재한다
 * 3. 레이아웃이 참조하는 이미지가 public/images/didimdol 에 존재한다 (빌드가 dist 로 복사)
 * 4. 홈 경로와 준비 중 화면 경로가 routes.json 에 등록되어 있다
 * 5. 헤더 메뉴 버튼은 전체 메뉴 상태를 열고, 패널·배경은 같은 상태로 토글된다
 * 6. 로그인 전용 데이터 소스는 비회원에게서 요청·에러 처리되지 않는다
 *    (조건 키는 엔진이 읽는 `if` — `condition` 은 무시된다. 비회원이 직무 탐색에 들어오면
 *     건너뛴 요청이 401 로 처리되어 시스템 기본 핸들러가 돌고 "네트워크" 오류 토스트가 떴다)
 */

import { describe, it, expect } from 'vitest';
import { existsSync, readFileSync } from 'node:fs';
import { resolve } from 'node:path';

import base from '../../layouts/_user_base.json';
import home from '../../layouts/didimdol/home.json';
import comingSoon from '../../layouts/didimdol/coming_soon.json';
import jobs from '../../layouts/didimdol/jobs.json';
import jobDetail from '../../layouts/didimdol/job_detail.json';
import mentoringRoom from '../../layouts/didimdol/mentoring_room.json';
import notice from '../../layouts/didimdol/notice.json';
import noticeDetail from '../../layouts/didimdol/notice_detail.json';
import mentoring from '../../layouts/didimdol/mentoring.json';
import interviews from '../../layouts/didimdol/interviews.json';
import mentoringDetail from '../../layouts/didimdol/mentoring_detail.json';
import mentoringWrite from '../../layouts/didimdol/mentoring_write.json';
import explore from '../../layouts/didimdol/explore.json';
import profile from '../../layouts/didimdol/profile.json';
import components from '../../components.json';
import routes from '../../routes.json';
import ko from '../../lang/partial/ko/didimdol.json';
import en from '../../lang/partial/en/didimdol.json';

type Node = {
  id?: string;
  type?: string;
  name?: string;
  props?: Record<string, any>;
  children?: Node[];
  actions?: any[];
  responsive?: Record<string, any>;
  [key: string]: any;
};

const ROOT = resolve(__dirname, '../..');

function walk(input: unknown, visit: (node: Node) => void): void {
  if (Array.isArray(input)) {
    input.forEach((n) => walk(n, visit));
    return;
  }
  if (!input || typeof input !== 'object') return;
  const node = input as Node;
  if (node.type && node.name) visit(node);
  for (const value of Object.values(node)) {
    if (value && typeof value === 'object') walk(value, visit);
  }
}

function findById(id: string): Node | undefined {
  let found: Node | undefined;
  walk(base, (n) => {
    if (n.id === id) found = n;
  });
  return found;
}

const didimdolNodes: Node[] = [
  findById('didimdol_desktop_header'),
  findById('didimdol_menu_overlay'),
  findById('didimdol_menu_panel'),
  findById('didimdol_footer'),
  findById('didimdol_mobile_header'),
  findById('didimdol_m_menu_overlay'),
  findById('didimdol_m_menu_panel'),
  findById('didimdol_bottom_tabs'),
  home,
  comingSoon,
  jobs,
  jobDetail,
  mentoringRoom,
  notice,
  noticeDetail,
  mentoring,
  interviews,
  mentoringDetail,
  mentoringWrite,
  explore,
  profile,
].filter(Boolean) as Node[];

function collectStrings(input: unknown, out: string[] = []): string[] {
  if (typeof input === 'string') out.push(input);
  else if (Array.isArray(input)) input.forEach((v) => collectStrings(v, out));
  else if (input && typeof input === 'object') Object.values(input).forEach((v) => collectStrings(v, out));
  return out;
}

function lookup(dict: Record<string, any>, key: string): unknown {
  return key.split('.').reduce<any>((cur, part) => (cur && typeof cur === 'object' ? cur[part] : undefined), dict);
}

describe('디딤돌 레이아웃 구조', () => {
  it('헤더·전체 메뉴·푸터·모바일 앱 바·하단 탭 노드가 기본 레이아웃에 존재한다', () => {
    expect(didimdolNodes).toHaveLength(21);
  });

  it('관리자 링크는 관리자 계정에게만, 데스크톱·모바일 모두에 보인다', () => {
    for (const id of ['didimdol_desktop_header', 'didimdol_menu_panel', 'didimdol_m_menu_panel']) {
      let link: Node | undefined;
      walk(findById(id), (n) => {
        if (n.props?.['data-testid'] === 'didimdol-admin-link') link = n;
      });
      expect(link?.name, id).toBe('A');
      expect(link?.props?.href, id).toBe('/admin');
      expect(link?.if, id).toBe('{{_global.currentUser?.is_admin}}');
    }
  });

  it('채용공고 목록·상세·홈 카드는 수집한 정부출연연구기관 인턴 공고 API 를 읽는다 (예시 데이터 없음)', () => {
    const API = '/api/modules/sirsoft-jobfit/internships';
    const list = (jobs as any).data_sources?.find((d: any) => d.id === 'internships');
    expect(list?.endpoint).toBe(API);
    expect(list?.params).toMatchObject({ field: '{{query.field ?? \'\'}}', target: '{{query.target ?? \'\'}}' });
    expect((jobs as any).initLocal?.jobs).toBeUndefined();

    const detail = (jobDetail as any).data_sources?.find((d: any) => d.id === 'internship');
    expect(detail?.endpoint).toBe(`${API}/{{route.id}}`);
    // 숨김·삭제된 공고는 오류 토스트가 아니라 「찾을 수 없음」 화면
    expect(detail?.errorHandling?.['404']).toMatchObject({ handler: 'setState', params: { jobNotFound: true } });

    const homeDs = (home as any).data_sources?.find((d: any) => d.id === 'homeInterns');
    expect(homeDs?.endpoint).toBe(API);
    expect(collectStrings(home)).toContain('/jobs/{{job.id}}');
    expect(collectStrings(home).some((s) => /^\/jobs\/[a-z-]+$/.test(s))).toBe(false);
  });

  it('홈의 트렌드·인터뷰·멘토링·인턴 구역은 화면 폭과 관계없이 보인다 (1024px 미만에서 빠지지 않는다)', () => {
    let shared: Node | undefined;
    walk(home, (n) => {
      if (n.props?.['data-testid'] === 'didimdol-home-shared') shared = n;
    });
    expect(shared).toBeDefined();
    expect(String(shared?.props?.className)).not.toMatch(/(^|\s)hidden(\s|$)/);
    const ids: string[] = [];
    walk(shared, (n) => {
      if (n.props?.['data-testid']) ids.push(n.props['data-testid']);
    });
    expect(ids).toContain('didimdol-mentoring-list');
    expect(ids).toContain('didimdol-trend-banner');
    expect(ids).toContain('didimdol-learning-banner');
    expect(ids).not.toContain('didimdol-home-care');
    const texts = collectStrings(shared);
    for (const key of ['home.stories_title', 'home.mentoring_title', 'home.intern_title', 'trend.eyebrow', 'trend.learning_title']) {
      expect(texts, key).toContain(`$t:didimdol.${key}`);
    }
  });

  it('자기상태표는 디딤돌 항목 다섯 가지를 저장하고, 비회원일 때는 상태표 API를 부르지 않는다', () => {
    const byPath = new Map((routes as any).routes.map((r: any) => [r.path, r]));
    expect((byPath.get('/jobfit/profile') as any).layout).toBe('didimdol/profile');
    expect((byPath.get('/jobfit/profile') as any).auth_required).toBe(true);
    const saveBody = collectStrings(profile).find((s) => s.includes('interest_fields:') && s.includes('next_step:'));
    for (const key of ['interest_fields', 'interest_note', 'experience_note', 'explore_note', 'next_step']) {
      expect(saveBody, key).toContain(`${key}:`);
    }
    const ds = (explore as any).data_sources.find((d: any) => d.id === 'profile');
    expect(ds.if).toContain('_global.currentUser');
  });

  it('직무 탐색에 AI 직무검사 카드가 남아 있지 않다 (분야 소개 ai_* 키는 그대로)', () => {
    expect((ko as any).explore.ai_title).toBe('데이터 속에서 의미를 찾는 일');
    const texts = collectStrings(explore).join('\n');
    expect(texts).not.toContain('explore.aitest');
    expect(texts).not.toContain('/ai-test');
  });

  it('화면 이동 성능: 공통 레이아웃은 쓰지 않는 데이터 소스를 부르지 않고, 전체 메뉴는 열 때만 그린다', () => {
    const ids = ((base as any).data_sources ?? []).map((d: any) => d.id);
    for (const unused of ['boards', 'cart', 'notifications', 'notification_unread_count']) {
      expect(ids, unused).not.toContain(unused);
    }
    for (const id of ['didimdol_menu_overlay', 'didimdol_menu_panel', 'didimdol_m_menu_overlay', 'didimdol_m_menu_panel']) {
      const n = findById(id) as any;
      expect(n.if, id).toBe('{{false}}');
      const bp = n.responsive?.desktop ?? n.responsive?.portable;
      expect(bp?.if, id).toBe('{{!!_global.didimdolMenuOpen}}');
    }
  });

  it('상단 메뉴와 직무 탐색 탭은 슬라이딩 언더라인(SlidingNav)을 쓴다', () => {
    let header: any;
    walk(findById('didimdol_desktop_header'), (n) => { if (n.name === 'SlidingNav') header = n; });
    expect(header?.props?.items?.map((i: any) => i.key)).toEqual(['home', 'explore', 'interviews', 'mentoring', 'notice']);
    for (const layout of [explore, jobs]) {
      let tabs: any;
      walk(layout, (n) => { if (n.name === 'SlidingNav') tabs = n; });
      expect(tabs?.props?.navKey).toBe('didimdol-explore-tabs');
    }
  });

  it('번역 키를 표현식 문자열 안에 넣지 않는다 (번역되지 않고 키가 그대로 보인다)', () => {
    const bad = didimdolNodes.flatMap((root) => collectStrings(root)).filter((s) => /\{\{[^}]*\$t:/.test(s));
    expect(bad).toEqual([]);
  });

  it('맞는자리 시절 모바일 툴바·드로어가 남아 있지 않다 (메뉴가 두 벌 열리지 않도록)', () => {
    expect(findById('mobile_header')).toBeUndefined();
    expect(findById('mobile_nav_drawer')).toBeUndefined();
  });

  it('로그인한 사용자는 데스크톱·모바일 어디서든 로그아웃할 수 있다', () => {
    for (const id of ['didimdol_desktop_header', 'didimdol_menu_panel', 'didimdol_m_menu_panel']) {
      let logout = false;
      walk(findById(id), (n) => {
        if (n.actions?.some((a: any) => a.handler === 'logout')) logout = true;
      });
      expect(logout, id).toBe(true);
    }
  });

  it('사용하는 모든 컴포넌트가 components.json 에 선언되어 있다', () => {
    const declared = new Set<string>();
    for (const group of Object.values((components as any).components as Record<string, any>)) {
      if (Array.isArray(group)) group.forEach((c: any) => c?.name && declared.add(`${c.type}:${c.name}`));
    }
    const used = new Set<string>();
    didimdolNodes.forEach((root) =>
      walk(root, (n) => {
        if (n.type === 'basic' || n.type === 'composite') used.add(`${n.type}:${n.name}`);
      }),
    );
    const missing = [...used].filter((c) => !declared.has(c));
    expect(missing).toEqual([]);
  });

  it('$t:didimdol.* 키가 ko·en 모두에 존재한다', () => {
    const keys = new Set<string>();
    [...didimdolNodes, routes].forEach((root) =>
      collectStrings(root).forEach((s) => {
        for (const m of s.matchAll(/\$t:didimdol\.([a-z0-9_.]+)/g)) keys.add(m[1]);
      }),
    );
    expect(keys.size).toBeGreaterThan(100);
    for (const [locale, dict] of [['ko', ko], ['en', en]] as const) {
      const missing = [...keys].filter((k) => typeof lookup(dict, k) !== 'string');
      expect(missing, locale).toEqual([]);
    }
  });

  it('참조하는 이미지 파일이 모두 존재한다', () => {
    const files = new Set<string>();
    didimdolNodes.forEach((root) =>
      collectStrings(root).forEach((s) => {
        const m = s.match(/[?&]file=images\/didimdol\/([\w.-]+)/);
        if (m) files.add(m[1]);
      }),
    );
    expect(files.size).toBeGreaterThan(20);
    const missing = [...files].filter((f) => !existsSync(resolve(ROOT, 'public/images/didimdol', f)));
    expect(missing).toEqual([]);
  });

  it('홈과 준비 중 화면 경로가 등록되어 있다', () => {
    const byPath = new Map((routes as any).routes.map((r: any) => [r.path, r.layout]));
    expect(byPath.get('/')).toBe('didimdol/home');
    expect(byPath.get('/jobs')).toBe('didimdol/jobs');
    expect(byPath.get('/jobs/:id')).toBe('didimdol/job_detail');
    // 없어진 화면의 옛 주소는 이어지는 화면으로 넘긴다
    const redirects = new Map((routes as any).routes.filter((r: any) => r.redirect).map((r: any) => [r.path, r.redirect]));
    expect(byPath.get('/care')).toBeUndefined();
    expect(redirects.get('/care')).toBe('/mentoring');
    expect(redirects.get('/care/rest')).toBe('/mentoring');
    expect(redirects.get('/ai-test')).toBe('/jobfit/profile');
    expect(redirects.get('/jobfit/report')).toBe('/jobfit/profile');
    expect(byPath.get('/mentoring/:id/room')).toBe('didimdol/mentoring_room');
    expect((routes as any).routes.find((r: any) => r.path === '/mentoring/:id/room').auth_required).toBe(true);
    expect(byPath.get('/notice')).toBe('didimdol/notice');
    expect(byPath.get('/notice/:id')).toBe('didimdol/notice_detail');
    expect(byPath.get('/jobfit')).toBe('didimdol/explore');
    expect((routes as any).routes.find((r: any) => r.path === '/jobfit').auth_required).toBe(false);
    expect(byPath.get('/mentoring')).toBe('didimdol/mentoring');
    expect(byPath.get('/mentoring/:id')).toBe('didimdol/mentoring_detail');
    expect(byPath.get('/mentoring/write')).toBe('didimdol/mentoring_write');
    const writeRoute = (routes as any).routes.find((r: any) => r.path === '/mentoring/write');
    expect(writeRoute.auth_required).toBe(true);
    // 정적 경로(/mentoring/write)가 동적 경로(/mentoring/:id)보다 먼저 와야 write 가 id 로 해석되지 않는다
    const order = (routes as any).routes.map((r: any) => r.path);
    expect(order.indexOf('/mentoring/write')).toBeLessThan(order.indexOf('/mentoring/:id'));
    expect(order.indexOf('/mentoring/:id/room')).toBeLessThan(order.indexOf('/mentoring/:id'));
  });

  it('메뉴 버튼이 전체 메뉴 상태를 열고, 패널과 배경이 그 상태로 토글된다', () => {
    let openButton: Node | undefined;
    walk(findById('didimdol_desktop_header'), (n) => {
      if (n.props?.['data-testid'] === 'didimdol-menu-open') openButton = n;
    });
    expect(openButton?.actions?.[0]).toMatchObject({
      handler: 'setState',
      params: { target: 'global', didimdolMenuOpen: true },
    });
    // 열림 상태는 렌더 조건(if)으로 판단한다 — 닫혀 있을 때는 그리지 않는다
    const toggled = [
      findById('didimdol_menu_panel')?.responsive?.desktop?.if,
      findById('didimdol_menu_overlay')?.responsive?.desktop?.if,
      findById('didimdol_m_menu_panel')?.responsive?.portable?.if,
      findById('didimdol_m_menu_overlay')?.responsive?.portable?.if,
    ];
    toggled.forEach((cls) => expect(cls ?? '').toContain('_global.didimdolMenuOpen'));

    let mobileOpen: Node | undefined;
    walk(findById('didimdol_mobile_header'), (n) => {
      if (n.props?.['data-testid'] === 'didimdol-m-menu-open') mobileOpen = n;
    });
    expect(mobileOpen?.actions?.[0]?.params).toMatchObject({ didimdolMenuOpen: true });
  });

  it('로그인 전용 데이터 소스는 if 로 조건을 걸고 401 을 조용히 처리한다', () => {
    const layouts = { base, home, comingSoon, jobs, jobDetail, mentoringRoom, notice, noticeDetail, mentoring, mentoringDetail, mentoringWrite, explore, profile };
    for (const [name, layout] of Object.entries(layouts)) {
      for (const ds of ((layout as any).data_sources ?? []) as any[]) {
        expect(ds, `${name}.${ds.id}: 'condition' 키는 엔진이 읽지 않는다 — 'if' 사용`).not.toHaveProperty('condition');
        const required = ds.auth_required === true || ds.auth_mode === 'required';
        if (required) {
          expect(ds.errorHandling?.['401']?.handler, `${name}.${ds.id}: 비회원 401 처리 필요`).toBeDefined();
        }
      }
    }
  });

  it('마이페이지: 쇼핑 탭(주문내역·찜 목록·배송지)은 빼고, 마일리지 탭은 멘토 이상에게만 보인다', () => {
    const nav = JSON.parse(readFileSync(resolve(__dirname, '../../layouts/partials/mypage/_tab_navigation.json'), 'utf-8'));
    expect(nav.props.tabs.map((t: any) => t.id)).toEqual(['profile', 'board', 'mileage', 'notifications', 'inquiries']);
    expect(nav.props.hiddenTabIds).toContain("_global.currentUser?.didimdol?.is_mentor ? [] : ['mileage']");
    const override = JSON.parse(readFileSync(resolve(__dirname, '../../extensions/sirsoft-ecommerce/mypage-profile-mileage-card.json'), 'utf-8'));
    expect(override.injections[0].components[0]).toMatchObject({ id: 'ext_my_mileage_card', if: '{{false}}' });
  });

  it('홈 연구 분야 카드는 긴 이름을 줄바꿈하고 카드 높이를 고정하지 않는다', () => {
    // 한 줄 고정(whitespace-nowrap)이면 여러 칸 데스크톱에서 영어 이름이 옆 카드로 넘쳐 붙어 보였다
    const isLabel = (c: any) => String(c?.text ?? '').startsWith('$t:didimdol.fields.');
    const cards: Node[] = [];
    walk(home as any, (n) => {
      if (n.name === 'Button' && (n.children ?? []).some(isLabel)) cards.push(n);
    });
    const labels = cards.flatMap((c) => (c.children ?? []).filter(isLabel));
    expect(labels).toHaveLength(10);
    labels.forEach((n) => {
      expect(n.props?.className).not.toContain('whitespace-nowrap');
      expect(n.props?.className).toContain('text-center');
      expect(n.props?.className).toContain('break-keep');
    });
    expect(cards).toHaveLength(10);
    cards.forEach((n) => expect(n.props?.className).not.toMatch(/(^|\s)h-\[/));
  });
});
