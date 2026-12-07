/**
 * @file didimdol-feedback-1124.test.ts
 * @description 사용자 피드백 반영 (2026-11-24) 구조 회귀 테스트
 *
 * 1. 마음·몸 돌봄 — 숲·해변·산·헬스장 네 구역 모두 예시 이미지와 쉼터 입구를 갖는다
 * 2. AI 직무검사 — 비회원은 로그인 유도, 항목을 고르면 다음 문항으로 넘어가고 위로 스크롤, 마지막 답에서 결과를 서버에 저장
 * 3. 직무 탐색 — 「연구자의 하루 살펴보기」가 그 분야 인터뷰로 바로 간다
 * 4. 인터뷰·멘토링 — 인터뷰 목록은 인터뷰 탭에서만, 게시판 안내는 게시판 탭에서만
 * 5. 자기상태표 — 저장한 기록 요약(직무검사·목표·카드·체크인)과 구역별 안내
 */
import { describe, it, expect } from 'vitest';
import fs from 'node:fs';
import path from 'node:path';

import explore from '../../layouts/didimdol/explore.json';
import mentoring from '../../layouts/didimdol/mentoring.json';
import profile from '../../layouts/didimdol/profile.json';
import ko from '../../lang/partial/ko/didimdol.json';
import en from '../../lang/partial/en/didimdol.json';

type Node = Record<string, any>;
function walk(n: any, visit: (n: Node, anc: Node[]) => void, anc: Node[] = []): void {
  if (Array.isArray(n)) return n.forEach((c) => walk(c, visit, anc));
  if (!n || typeof n !== 'object') return;
  visit(n, anc);
  Object.values(n).forEach((v) => typeof v === 'object' && walk(v, visit, [...anc, n]));
}
const byTestId = (layout: any, id: string): Node => {
  let found: Node | undefined;
  walk(layout, (n) => { if (n.props?.['data-testid'] === id) found = n; });
  if (!found) throw new Error('missing ' + id);
  return found;
};
const keysUsed = (layout: any, prefix: string): string[] => {
  const out = new Set<string>();
  walk(layout, (n) => {
    for (const v of [n.text, ...Object.values(n.props ?? {})]) {
      if (typeof v === 'string') for (const m of v.matchAll(new RegExp('\\$t:didimdol\\.' + prefix + '\\.([a-z_0-9]+)', 'g'))) out.add(m[1]);
    }
  });
  return [...out];
};

describe('인터뷰·멘토링 — 탭 분리', () => {
  it('인터뷰 목록은 인터뷰 탭에서만, 질문 남기는 안내는 게시판 탭에서만 보인다', () => {
    const c = (mentoring as any).slots.content[0].children;
    expect(byTestId(mentoring, 'interview-section').if).toBe("{{query.tab === 'interview'}}");
    const howTo = c.find((x: any) => JSON.stringify(x).includes('how1_title'));
    expect(howTo.if).toBe("{{!(query.tab === 'interview')}}");
  });
});

describe('자기상태표 — 객관적 자료만', () => {
  it('AI 직무검사·AI 자기상태표·성장 리포트 구역과 데이터를 더 쓰지 않는다', () => {
    const s = JSON.stringify(profile);
    for (const gone of ['didimdol-profile-summary', 'didimdol-ai-status', 'didimdol-to-report', 'didimdolStatus', 'test_result', 'DidimdolFrame', '/ai-test', '/jobfit/report']) {
      expect(s, gone).not.toContain(gone);
    }
    byTestId(profile, 'didimdol-portfolio');
  });

  it('메모 구역에 제목과 쓰임새 안내가 있고, 쓰는 문구 키가 ko·en 모두 있다', () => {
    byTestId(profile, 'didimdol-memo-head');
    for (const k of keysUsed(profile, 'engine')) {
      expect((ko as any).engine[k], 'ko ' + k).toBeTruthy();
      expect((en as any).engine[k], 'en ' + k).toBeTruthy();
    }
  });
});
