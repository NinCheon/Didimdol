/**
 * @file mypage-portfolio-card.test.ts
 * @description 마이페이지 프로필 — 「내 포트폴리오」 요약 카드 구조 회귀 테스트
 *
 * 1. 프로필 카드 바로 아래(연락처·위치 카드 위)에 놓인다
 * 2. 정리 결과가 있으면 요약·분야·기술·추천 공고(최대 3개)를, 없으면 정리하러 가는 안내를 보여 준다
 * 3. 정리·삭제는 자기상태표에서 한다 — 여기서는 요청을 보내지 않는다 (읽기 전용)
 */
import { describe, it, expect } from 'vitest';

import view from '../../layouts/partials/mypage/profile/_view.json';
import profileLayout from '../../layouts/mypage/profile.json';
import ko from '../../lang/partial/ko/didimdol.json';
import en from '../../lang/partial/en/didimdol.json';

type Node = { id?: string; comment?: string; name?: string; text?: string; if?: string; props?: Record<string, any>; actions?: any[]; children?: Node[]; iteration?: any };

function walk(n: any, visit: (n: Node) => void): void {
  if (Array.isArray(n)) return n.forEach((c) => walk(c, visit));
  if (!n || typeof n !== 'object') return;
  visit(n);
  Object.values(n).forEach((v) => typeof v === 'object' && walk(v, visit));
}
const byTestId = (id: string): Node => {
  let found: Node | undefined;
  walk(view, (n) => { if (n.props?.['data-testid'] === id) found = n; });
  if (!found) throw new Error('missing ' + id);
  return found;
};

describe('마이페이지 — 내 포트폴리오 카드', () => {
  it('프로필 카드 바로 다음에 놓인다 (연락처·자기소개 등은 환경설정으로 옮겼다)', () => {
    const order = (view as any).children.map((c: Node) => c.id ?? c.comment ?? '');
    const card = order.indexOf('profile_view_portfolio_card');
    expect(card).toBeGreaterThan(0);
    expect(order[card - 1]).toContain('프로필 카드');
  });

  it('포트폴리오 데이터 소스를 로그인 상태로 불러온다', () => {
    const ds = (profileLayout as any).data_sources.find((d: any) => d.id === 'portfolio');
    expect(ds).toMatchObject({ endpoint: '/api/modules/sirsoft-jobfit/me/jobfit/portfolio', method: 'GET', auth_required: true, auto_fetch: true });
  });

  it('정리 결과가 있으면 요약을, 없으면(불러온 뒤) 정리하러 가는 안내를 보여 준다', () => {
    expect(byTestId('mypage-portfolio-summary').if).toBe('{{!!portfolio?.data?.portfolio}}');
    expect(byTestId('mypage-portfolio-empty').if).toBe('{{portfolio?.data !== undefined && !portfolio?.data?.portfolio}}');
    expect(byTestId('mypage-portfolio-go').actions![0].params.path).toBe('/jobfit/profile');
    expect(byTestId('mypage-portfolio-manage').actions![0].params.path).toBe('/jobfit/profile');
  });

  it('추천 공고는 3개까지, 누르면 공고 상세로 간다', () => {
    const rec = byTestId('mypage-portfolio-rec');
    expect(rec.iteration.source).toBe('{{(portfolio?.data?.recommendations ?? []).slice(0, 3)}}');
    expect(rec.actions![0].params.path).toBe('/jobs/{{rec?.internship?.id}}');
  });

  it('카드는 읽기 전용이다 — 정리·삭제 요청을 보내지 않는다', () => {
    let apiCalls = 0;
    walk(byTestId('mypage-portfolio-card'), (n) => { apiCalls += JSON.stringify(n.actions ?? []).split('"apiCall"').length - 1; });
    expect(apiCalls).toBe(0);
  });

  it('카드 문구 키가 ko·en 양쪽에 있다', () => {
    for (const k of ['title', 'manage', 'strengths', 'recs_title', 'analyzed_at', 'mypage_empty', 'go_analyze']) {
      expect((ko as any).portfolio[k], 'ko ' + k).toBeTruthy();
      expect((en as any).portfolio[k], 'en ' + k).toBeTruthy();
    }
  });
});
