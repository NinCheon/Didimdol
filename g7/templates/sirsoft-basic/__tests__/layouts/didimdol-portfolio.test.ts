/**
 * @file didimdol-portfolio.test.ts
 * @description 자기상태표 「내 포트폴리오」 구역 구조 회귀 테스트
 *
 * 1. 업로드 — GitHub 주소·PDF 중 하나가 있어야 정리 버튼이 열리고, PDF(File)는 전역 상태로 multipart 전송한다
 *    (지역 상태 병합은 File 을 일반 객체로 복사해 서버가 "파일이 아니다(422)" 로 거절했다)
 * 2. 성공 — 결과를 다시 불러오고, 서버가 더한 관심 분야를 화면의 자기상태표 선택에도 반영한다
 * 3. 결과·추천 — 결과가 있을 때만 보이고, 추천 카드는 공고 상세로 이동한다
 * 4. 삭제 — 확인을 한 번 더 거친다
 * 5. 다국어 키·FileInput 컴포넌트 등록
 */
import { describe, it, expect } from 'vitest';

import profile from '../../layouts/didimdol/profile.json';
import components from '../../components.json';
import palette from '../../editor-spec/componentPalette.json';
import nesting from '../../editor-spec/nesting.json';
import capabilities from '../../editor-spec/componentCapabilities.json';
import ko from '../../lang/partial/ko/didimdol.json';
import en from '../../lang/partial/en/didimdol.json';

type Node = { name?: string; text?: string; if?: string; props?: Record<string, any>; actions?: any[]; children?: Node[]; iteration?: any };

function walk(n: any, visit: (n: Node) => void): void {
  if (Array.isArray(n)) return n.forEach((c) => walk(c, visit));
  if (!n || typeof n !== 'object') return;
  visit(n);
  Object.values(n).forEach((v) => typeof v === 'object' && walk(v, visit));
}
const byId = (id: string): Node => {
  let found: Node | undefined;
  walk(profile, (n) => { if (n.props?.['data-testid'] === id) found = n; });
  if (!found) throw new Error('missing ' + id);
  return found;
};
const EP = '/api/modules/sirsoft-jobfit/me/jobfit/portfolio';

describe('자기상태표 — 내 포트폴리오', () => {
  it('포트폴리오 데이터 소스는 로그인 전용이고 401 을 로그인 이동으로 처리한다', () => {
    const ds = (profile as any).data_sources.find((d: any) => d.id === 'portfolio');
    expect(ds).toMatchObject({ endpoint: EP, method: 'GET', auth_required: true, auto_fetch: true });
    expect(ds.errorHandling['401'].handler).toBe('redirectToLoginWithReturn');
  });

  it('정리 버튼은 주소나 PDF 가 있어야 열리고, PDF 는 전역 상태의 File 을 multipart 로 보낸다', () => {
    const btn = byId('didimdol-portfolio-analyze');
    expect(btn.props?.disabled).toContain("(_local.portfolioForm?.github_url ?? '').trim() !== ''");
    expect(btn.props?.disabled).toContain('!!_global.didimdolPortfolioFile');
    const api = btn.actions![0].actions.find((a: any) => a.handler === 'apiCall');
    expect(api.target).toBe(EP);
    expect(api.params.method).toBe('POST');
    expect(api.params.contentType).toBe('multipart/form-data');
    expect(api.params.body.pdf).toBe('{{_global.didimdolPortfolioFile ?? undefined}}');

    const fileInput = byId('didimdol-portfolio-pdf');
    expect(fileInput.name).toBe('FileInput');
    const setFile = JSON.stringify(fileInput.actions);
    expect(setFile).toContain('"target":"global"');
    expect(setFile).toContain('"didimdolPortfolioFile":"{{$event.target.value}}"');
  });

  it('성공하면 결과를 다시 불러오고 서버가 더한 관심 분야를 화면 선택에도 반영한다', () => {
    const api = byId('didimdol-portfolio-analyze').actions![0].actions.find((a: any) => a.handler === 'apiCall');
    const handlers = api.onSuccess.map((a: any) => a.handler);
    expect(handlers).toContain('refetchDataSource');
    expect(api.onSuccess.find((a: any) => a.handler === 'refetchDataSource').params.dataSourceId).toBe('portfolio');
    const merge = api.onSuccess.find((a: any) => a.params?.['profileForm.interest_fields']);
    expect(merge.params['profileForm.interest_fields']).toContain('response.data?.added_fields');
    // 실패 시 서버 문구와 필드 오류를 보여 준다
    expect(JSON.stringify(api.onError)).toContain('portfolioErrors');
  });

  it('결과와 추천은 정리 결과가 있을 때만 보이고, 추천 카드는 공고 상세로 간다', () => {
    expect(byId('didimdol-portfolio-result').if).toBe('{{!!portfolio?.data?.portfolio}}');
    expect(byId('didimdol-portfolio-recs').if).toBe('{{!!portfolio?.data?.portfolio}}');
    const card = byId('didimdol-portfolio-rec');
    expect(card.iteration.source).toBe('{{portfolio?.data?.recommendations ?? []}}');
    expect(card.actions![0].params.path).toBe('/jobs/{{rec?.internship?.id}}');
  });

  it('삭제는 확인 단계를 거쳐 DELETE 를 보낸다', () => {
    expect(JSON.stringify(byId('didimdol-portfolio-delete').actions)).not.toContain('DELETE');
    const confirm = byId('didimdol-portfolio-delete-confirm');
    expect(confirm.if).toBe('{{!!_local.portfolioConfirmDelete}}');
    expect(confirm.actions![0].actions[0]).toMatchObject({ handler: 'apiCall', target: EP, params: { method: 'DELETE' } });
  });

  it('개인정보 안내(국외 전송·원본 미저장)가 업로드 구역에 있다', () => {
    expect(byId('didimdol-portfolio-privacy').text).toBe('$t:didimdol.portfolio.privacy_note');
    expect((ko as any).portfolio.privacy_note).toContain('Anthropic');
    expect((ko as any).portfolio.privacy_note).toContain('저장하지 않');
  });

  it('구역이 쓰는 $t:didimdol.portfolio.* 키가 ko·en 양쪽에 있다', () => {
    const keys = new Set<string>();
    walk(byId('didimdol-portfolio'), (n) => {
      for (const v of [n.text, ...Object.values(n.props ?? {})]) {
        const m = typeof v === 'string' ? v.match(/^\$t:didimdol\.portfolio\.([a-z_]+)/) : null;
        if (m) keys.add(m[1]);
      }
      for (const a of JSON.stringify(n.actions ?? []).matchAll(/\$t:didimdol\.portfolio\.([a-z_]+)/g)) keys.add(a[1]);
    });
    expect(keys.size).toBeGreaterThan(20);
    for (const k of keys) {
      expect((ko as any).portfolio[k], 'ko ' + k).toBeTruthy();
      expect((en as any).portfolio[k], 'en ' + k).toBeTruthy();
    }
  });

  it('FileInput 이 컴포넌트 목록과 편집기 스펙 네 곳에 모두 등록돼 있다', () => {
    expect((components as any).components.basic.some((c: any) => c.name === 'FileInput')).toBe(true);
    expect((palette as any).entries.FileInput).toBeTruthy();
    expect((palette as any).groups.some((g: any) => (g.components ?? []).includes('FileInput'))).toBe(true);
    expect((nesting as any).draggable).toContain('FileInput');
    expect((capabilities as any).FileInput.events).toContain('onChange');
  });
});
