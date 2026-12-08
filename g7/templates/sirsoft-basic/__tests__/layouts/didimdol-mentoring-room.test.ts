/**
 * @file didimdol-mentoring-room.test.ts
 * @description 멘토링 미팅룸 · 정출연 트렌드 배너 · 학습 추천 배너 구조 회귀 테스트 (2026-12-07)
 *
 * 1. 멘토링 질문 상세 — 미팅룸 카드(입장 버튼은 들어갈 수 있는 사람에게 보이고 언제든 눌림)와 일정 조율 패널(제안하면 바로 들어가기)
 * 2. 미팅룸 화면 — 로그인 전용 경로, MeetingRoom 컴포넌트에 질문 번호 전달
 * 3. 홈 — 맨 위 큰 트렌드 배너 + 오른쪽 작은 학습 추천 배너, 데이터 소스
 * 4. 마음돌봄·AI 직무검사 화면이 어디에도 남아 있지 않다
 */
import { describe, it, expect } from 'vitest';
import fs from 'node:fs';
import path from 'node:path';

import mentoringDetail from '../../layouts/didimdol/mentoring_detail.json';
import mentoringRoom from '../../layouts/didimdol/mentoring_room.json';
import home from '../../layouts/didimdol/home.json';
import routes from '../../routes.json';
import components from '../../components.json';
import ko from '../../lang/partial/ko/didimdol.json';
import en from '../../lang/partial/en/didimdol.json';

type Node = Record<string, any>;
function walk(n: any, visit: (n: Node) => void): void {
  if (Array.isArray(n)) return n.forEach((c) => walk(c, visit));
  if (!n || typeof n !== 'object') return;
  visit(n);
  Object.values(n).forEach((v) => typeof v === 'object' && walk(v, visit));
}
const byTestId = (layout: any, id: string): Node => {
  let found: Node | undefined;
  walk(layout, (n) => { if (n.props?.['data-testid'] === id) found = n; });
  if (!found) throw new Error('missing ' + id);
  return found;
};
const allByTestId = (layout: any, id: string): Node[] => {
  const out: Node[] = [];
  walk(layout, (n) => { if (n.props?.['data-testid'] === id) out.push(n); });
  return out;
};
/** 쓰는 $t:didimdol.{section}.* 키와 $t('didimdol.{section}. …') 접두가 ko·en 모두에 있다 */
const allKeysExist = (layout: any, section: string) => {
  const used = new Set<string>();
  walk(layout, (n) => {
    for (const v of [n.text, ...Object.values(n.props ?? {})]) {
      if (typeof v === 'string') for (const m of v.matchAll(new RegExp('\\$t:didimdol\\.' + section + '\\.([a-z_0-9]+)', 'g'))) used.add(m[1]);
    }
  });
  expect(used.size).toBeGreaterThan(0);
  for (const k of used) {
    expect((ko as any)[section][k], `ko ${section}.${k}`).toBeTruthy();
    expect((en as any)[section][k], `en ${section}.${k}`).toBeTruthy();
  }
};
const API = '/api/modules/sirsoft-jobfit/mentoring/posts/{{route.id}}/room';

describe('멘토링 질문 상세 — 미팅룸 카드', () => {
  it('로그인했을 때만 미팅룸 상태를 부르고, 비로그인·실패는 조용히 처리한다', () => {
    const ds = (mentoringDetail as any).data_sources.find((d: any) => d.id === 'mroom');
    expect(ds).toMatchObject({ endpoint: API, method: 'GET', auth_mode: 'required', if: '{{!!_global.currentUser?.uuid}}' });
    expect(ds.errorHandling['401'].handler).toBe('setState');
    expect(ds.errorHandling.default.handler).toBe('setState');
  });

  it('카드는 질문 본문 바로 다음에 오고, 일정 조율 패널이 그 뒤에 온다', () => {
    const left = (mentoringDetail as any).slots.content[0].children[1].children[0].children;
    expect(left[0].props['data-testid']).toBe('didimdol-mentoring-post');
    expect(left[1].props['data-testid']).toBe('didimdol-room-card');
    expect(left[2].props['data-testid']).toBe('didimdol-room-schedule');
    expect(left[2].if).toBe("{{!!mroom?.data && mroom?.data.role !== 'visitor'}}");
  });

  it('입장 버튼은 들어갈 수 있는 사람(멘티·그 방의 멘토·빈 방의 멘토)에게 보이고, 막지 않고 미팅룸 화면으로 간다', () => {
    const enter = byTestId(mentoringDetail, 'didimdol-room-enter');
    expect(enter.if).toBe('{{!!mroom?.data?.can_enter}}');
    expect(enter.props.disabled).toBeUndefined();
    expect(enter.actions[0]).toMatchObject({ handler: 'navigate', params: { path: '/mentoring/{{route.id}}/room' } });
    // 비로그인에게는 로그인 버튼
    expect(byTestId(mentoringDetail, 'didimdol-room-login').actions[0].handler).toBe('redirectToLoginWithReturn');
  });

  it('입장 안내는 멘토 자리 상태로 갈린다 — 시간 창 조건은 남아 있지 않다', () => {
    const hint = byTestId(mentoringDetail, 'didimdol-room-enter-hint');
    expect(hint.children.map((c: any) => c.text)).toEqual([
      '$t:didimdol.room.hint_open', '$t:didimdol.room.hint_claim', '$t:didimdol.room.hint_wait_mentor',
    ]);
    expect(JSON.stringify(mentoringDetail)).not.toContain('mroom?.data?.window');
  });

  it('시간을 제안하면 제안한 시각 안내와 바로 들어가기 버튼이 뜬다', () => {
    const schedule = byTestId(mentoringDetail, 'didimdol-room-schedule');
    const notice = byTestId(schedule, 'didimdol-room-proposed');
    expect(schedule.children[1]).toBe(notice);
    expect(notice.if).toBe('{{!!_local.roomProposed && !!mroom?.data?.can_enter}}');
    expect(JSON.stringify(notice)).toContain('$t:didimdol.room.proposed_notice|time={{_local.roomProposed');
    const go = byTestId(notice, 'didimdol-room-proposed-enter');
    expect(go.actions[0]).toMatchObject({ handler: 'navigate', params: { path: '/mentoring/{{route.id}}/room' } });
    const submit = byTestId(mentoringDetail, 'didimdol-room-propose-submit');
    expect(submit.actions[0].onSuccess[0].params.roomProposed).toContain('s.mine');
  });

  it('제안 목록의 수락·거절·철회는 각자 권한이 있을 때만 보이고 API 를 부른 뒤 상태를 다시 읽는다', () => {
    const slot = byTestId(mentoringDetail, 'didimdol-room-slot');
    expect(slot.iteration).toMatchObject({ source: '{{mroom?.data?.slots ?? []}}', item_var: 'slot' });
    const cases: Array<[string, string, string]> = [
      ['didimdol-room-slot-accept', '{{!!slot.can_accept}}', '/slots/{{slot.id}}/accept'],
      ['didimdol-room-slot-decline', '{{!!slot.can_decline}}', '/slots/{{slot.id}}/decline'],
      ['didimdol-room-slot-withdraw', '{{!!slot.can_withdraw}}', '/slots/{{slot.id}}/decline'],
    ];
    for (const [id, cond, suffix] of cases) {
      const btn = byTestId(slot, id);
      expect(btn.if, id).toBe(cond);
      const action = btn.actions[0];
      expect(action).toMatchObject({ handler: 'apiCall', target: API + suffix, params: { method: 'POST' } });
      expect(action.onSuccess[0]).toMatchObject({ handler: 'refetchDataSource', params: { dataSourceId: 'mroom' } });
    }
  });

  it('시간 제안은 분 단위 날짜·시각 입력으로 보내고, 성공하면 입력을 비우고 다시 읽는다', () => {
    const form = byTestId(mentoringDetail, 'didimdol-room-propose');
    expect(form.if).toBe('{{!!mroom?.data?.can_propose}}');
    const input = byTestId(form, 'didimdol-room-time');
    expect(input.props).toMatchObject({ type: 'datetime-local', step: 60, value: "{{_local.slotTime ?? ''}}" });
    const submit = byTestId(form, 'didimdol-room-propose-submit');
    expect(submit.actions[0]).toMatchObject({ handler: 'apiCall', target: API + '/slots', params: { method: 'POST', body: { starts_at: '{{_local.slotTime}}' } } });
    expect(submit.actions[0].onSuccess.map((a: any) => a.handler)).toEqual(['setState', 'refetchDataSource', 'toast']);
    // 검증 오류는 시각 칸의 사유를 먼저 보여 준다
    expect(submit.actions[0].onError[0].params.message).toBe('{{error.errors?.starts_at?.[0] ?? error.message}}');
  });

  it('쓰는 문구 키가 ko·en 모두 있다', () => {
    allKeysExist(mentoringDetail, 'room');
    for (const s of ['proposed', 'accepted', 'declined', 'withdrawn']) {
      expect((ko as any).room.slot_status[s]).toBeTruthy();
      expect((en as any).room.slot_status[s]).toBeTruthy();
    }
  });
});

describe('미팅룸 화면', () => {
  it('로그인 전용 경로이고 질문 번호를 MeetingRoom 에 넘긴다', () => {
    const r = (routes as any).routes.find((x: any) => x.path === '/mentoring/:id/room');
    expect(r).toMatchObject({ layout: 'didimdol/mentoring_room', auth_required: true });
    let room: Node | undefined;
    walk(mentoringRoom, (n) => { if (n.name === 'MeetingRoom') room = n; });
    expect(room).toMatchObject({ type: 'composite', props: { postId: '{{route.id}}' } });
    allKeysExist(mentoringRoom, 'room');
  });

  it('MeetingRoom 이 components.json 에 선언되고, 없어진 쉼터·AI 화면 컴포넌트는 빠졌다', () => {
    const names = new Set<string>();
    walk(components, (n) => { if (typeof n.name === 'string' && typeof n.type === 'string') names.add(n.name); });
    expect(names.has('MeetingRoom')).toBe(true);
    expect(names.has('RestSpace')).toBe(false);
    expect(names.has('DidimdolFrame')).toBe(false);
  });

  it('컴포넌트가 쓰는 room.* 문구가 ko·en 모두 있다', () => {
    const src = fs.readFileSync(path.resolve(__dirname, '../../src/components/composite/MeetingRoom.tsx'), 'utf-8');
    const keys = new Set([...src.matchAll(/\bt\('([a-z_]+)'/g)].map((m) => m[1]));
    expect(keys.size).toBeGreaterThan(20);
    for (const k of keys) {
      expect((ko as any).room[k], 'ko room.' + k).toBeTruthy();
      expect((en as any).room[k], 'en room.' + k).toBeTruthy();
    }
  });
});

describe('홈 — 정출연 트렌드 · 학습 추천', () => {
  it('트렌드는 공개 API, 맞춤 학습 추천은 로그인했을 때만 부르고 실패는 조용히 처리한다', () => {
    const byId = new Map((home as any).data_sources.map((d: any) => [d.id, d]));
    expect(byId.get('homeTrend')).toMatchObject({ endpoint: '/api/modules/sirsoft-jobfit/trends/latest', auth_mode: 'none' });
    expect(byId.get('homeLearning')).toMatchObject({ endpoint: '/api/modules/sirsoft-jobfit/me/jobfit/learning', auth_mode: 'required', if: '{{!!_global.currentUser?.uuid}}' });
    expect((byId.get('homeLearning') as any).errorHandling['401'].handler).toBe('setState');
  });

  it('홈 맨 위에 큰 트렌드 배너, 그 오른쪽 끝에 작은 학습 추천 배너가 있다', () => {
    const shared = byTestId(home, 'didimdol-home-shared');
    const first = shared.children[0];
    expect(first.props['data-testid']).toBe('didimdol-home-trend');
    const ids = first.children.map((c: any) => c.props['data-testid']);
    expect(ids).toEqual(['didimdol-trend-banner', 'didimdol-trend-empty', 'didimdol-learning-banner']);
    expect(first.props.className).toContain('lg:flex-row');
    expect(first.children[2].props.className).toContain('lg:w-[260px]');
    expect(first.children[0].props.className).toContain('flex-1');
  });

  it('배너는 AI 한 줄 요약이 없으면 집계 문장으로 대신하고, 주별 막대·역량·분야·마감 임박을 보여 준다', () => {
    const heads = allByTestId(home, 'didimdol-trend-headline');
    expect(heads).toHaveLength(2);
    expect(heads[1].text).toContain('$t:didimdol.trend.fallback_headline');
    for (const id of ['didimdol-trend-open', 'didimdol-trend-new', 'didimdol-trend-bachelor', 'didimdol-trend-momentum', 'didimdol-trend-weekly', 'didimdol-trend-insights', 'didimdol-trend-skills', 'didimdol-trend-fields', 'didimdol-trend-closing']) {
      byTestId(home, id);
    }
  });

  it('학습 추천은 맞춤 추천이 있으면 그것을, 없으면 공통 추천을 새 창 링크로 보여 준다', () => {
    const item = byTestId(home, 'didimdol-learning-item');
    expect(item.name).toBe('A');
    expect(item.props).toMatchObject({ href: '{{item.url}}', target: '_blank', rel: 'noopener noreferrer' });
    expect(item.iteration.source).toContain('homeLearning.data.items');
    expect(item.iteration.source).toContain('homeTrend?.data?.learning?.items');
    expect(byTestId(home, 'didimdol-learning-portfolio').actions[0].params.path).toBe('/jobfit/profile');
    allKeysExist(home, 'trend');
  });
});

describe('없어진 화면', () => {
  it('마음돌봄·AI 직무검사·성장 리포트 레이아웃과 메뉴 링크가 남아 있지 않다', () => {
    const dir = path.resolve(__dirname, '../../layouts/didimdol');
    for (const f of ['care.json', 'rest.json', 'ai_test.json', 'report.json']) {
      expect(fs.existsSync(path.join(dir, f)), f).toBe(false);
    }
    const base = fs.readFileSync(path.resolve(__dirname, '../../layouts/_user_base.json'), 'utf-8');
    for (const gone of ['"/care', '"/ai-test', 'nav.care', 'nav.ai_test']) expect(base, gone).not.toContain(gone);
    expect((ko as any).care).toBeUndefined();
    expect((ko as any).rest).toBeUndefined();
    expect((ko as any).nav.ai_test).toBeUndefined();
  });
});
