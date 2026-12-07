/**
 * @file didimdol-job-summary.test.tsx
 * @description 공고 상세 — AI 정리 결과 렌더링
 *
 * 1. 위쪽: 한 줄 요약·한눈에 보기 칸·학력 요건·지원 자격·마감·전형 절차·제출 서류·문의처를 정리로 채운다
 * 2. 근무지(본원·분원) 묶음이 둘 이상이면 버튼으로 고르고, 고른 묶음의 분야만 보인다
 * 3. 분야는 접혀 있고, 누르면 하는 일·자격 요건·관련 전공이 펼쳐진다 (모두 펼치기·접기)
 * 4. 정리가 아직 없으면 정리 중 안내와 원문 확인 안내, 원문을 못 읽었으면 원문 확인 안내
 *
 * 실제 job_detail.json 의 본문 전체를 DynamicRenderer 로 렌더링한다.
 *
 * @vitest-environment jsdom
 */

import React from 'react';
import { describe, it, expect, afterEach } from 'vitest';
import { act, fireEvent } from '@testing-library/react';
import { createLayoutTest, screen } from '@/core/template-engine/__tests__/utils/layoutTestUtils';
import { ComponentRegistry } from '@/core/template-engine/ComponentRegistry';

import jobDetail from '../../layouts/didimdol/job_detail.json';
import ko from '../../lang/partial/ko/didimdol.json';

const el = (tag: string) => {
  const C: React.FC<any> = ({ className, children, text, href, onClick, type, 'data-testid': testId, 'aria-expanded': expanded }) =>
    React.createElement(tag, { className, href, onClick, type, 'data-testid': testId, 'aria-expanded': expanded }, children ?? text);
  return C;
};
const TestImg: React.FC<any> = ({ src, alt, className }) => <img src={src} alt={alt} className={className} />;
const TestFragment: React.FC<{ children?: React.ReactNode }> = ({ children }) => <>{children}</>;

function setupRegistry(): void {
  const registry = ComponentRegistry.getInstance();
  const basic = (name: string, component: React.FC<any>) => ({ component, metadata: { name, type: 'basic' } });
  const tags: Record<string, string> = { Div: 'div', Span: 'span', P: 'p', H1: 'h1', H2: 'h2', H3: 'h3', Ul: 'ul', Li: 'li', A: 'a', Button: 'button' };
  (registry as any).registry = {
    ...Object.fromEntries(Object.entries(tags).map(([n, t]) => [n, basic(n, el(t))])),
    Img: basic('Img', TestImg),
    Fragment: { component: TestFragment, metadata: { name: 'Fragment', type: 'layout' } },
  };
}

const position = (name: string, extra: Record<string, any> = {}) => ({
  name, summary: '', headcount: '1명', department: '', location: '', period: '', pay: '',
  duties: [], requirements: [], preferred: [], majors: [], notes: [], ...extra,
});

const summary = {
  overview: '한국원자력연구원이 2026년 하반기 인턴연구원 21명을 뽑아요.',
  groups: [
    {
      name: '본원(대전)', location: '대전 유성구', summary: '17개 분야 17명', positions: [
        position('방사선 측정 및 교정', { summary: '방사선측정기 교정을 돕는 자리', duties: ['방사선 안전관리 장비 교정 기술 획득'], requirements: ['학력: 학사'], majors: ['방사선학', '원자력공학'] }),
        position('로봇 제어 SW', { headcount: '2명', department: '로봇응용연구실', duties: ['원격 조작 로봇 제어 소프트웨어 개발'], preferred: ['ROS 사용 경험'] }),
      ],
    },
    { name: '부산(기장)', location: '부산 기장군', summary: '2개 분야 3명', positions: [position('화학제품연구개발', { duties: ['방사성의약품 콜드키트 제조'] })] },
  ],
  position_count: 3,
  highlights: [{ label: '모집 인원', value: '20개 분야 21명' }, { label: '근무지', value: '대전·부산(기장)' }],
  education: '학사 학위 소지자 또는 졸업예정자',
  apply_start: '2026-08-01', apply_end: '2026-08-14', apply_end_text: '2026. 8. 14.(금) 18:00까지',
  eligibility: ['병역필 또는 면제자'], preferred: [],
  conditions: [{ label: '신분', value: '인턴연구원' }], benefits: [],
  schedule: [{ label: '접수 기간', value: '2026. 8. 1. ~ 8. 14.' }],
  process: ['서류전형', '면접전형'], documents: ['입사지원서', '졸업(예정)증명서'],
  how_to_apply: ['온라인 채용 사이트로 접수'], contact: ['인재경영팀 042-000-0000'], notes: [],
};

async function renderWith(content: any) {
  setupRegistry();
  const t = createLayoutTest({ version: '1.0.0', layout_name: 'job_summary_test', data_sources: [], components: (jobDetail as any).slots.content } as any, {
    translations: { didimdol: ko },
    locale: 'ko',
    routeParams: { id: '56' },
    initialData: { internship: { data: { id: 56, title: '인턴연구원 공개채용', institute: { name: '한국원자력연구원' }, targets: [], fields: [], apply_start_on: '2026-08-01', apply_end_on: '2026-08-14', content } } },
  });
  await t.render();
  return t;
}

const page = () => document.body.textContent ?? '';
const positionNames = () => screen.getAllByTestId('didimdol-job-summary-position').map((n) => n.querySelector('button span')?.textContent);

describe('공고 상세 — AI 정리 렌더링', () => {
  let t: Awaited<ReturnType<typeof renderWith>> | null = null;
  afterEach(() => {
    t?.cleanup();
    t = null;
  });

  const full = () => renderWith({
    summary, summarized_at: '2026-11-30T01:00:00+09:00', read_at: '2026-11-29T10:00:00+09:00',
    attachments: [
      { name: '(붙임1) 연수제안서 모음.pdf', url: 'https://www.kaeri.re.kr/down?id=1', ext: '.pdf', status: 'ok' },
      { name: '(붙임2) 입사지원서.hwp', url: '', ext: '.hwp', status: 'skipped_form' },
    ],
  });

  it('위쪽 카드를 정리로 채우고 원문 확인 안내는 감춘다', async () => {
    t = await full();
    expect(screen.getByTestId('didimdol-job-overview').textContent).toBe(summary.overview);
    expect(screen.getAllByTestId('didimdol-job-highlight').map((n) => n.textContent)).toEqual(['모집 인원20개 분야 21명', '근무지대전·부산(기장)']);
    expect(screen.getByTestId('didimdol-job-hero-education').textContent).toBe(summary.education);
    expect(screen.getByTestId('didimdol-job-qual-education').textContent).toContain(summary.education);
    expect(screen.getByTestId('didimdol-job-qual-list').textContent).toContain('병역필 또는 면제자');
    expect(screen.getByTestId('didimdol-job-apply-deadline').textContent).toContain('2026. 8. 14.(금) 18:00까지');
    expect(screen.getByTestId('didimdol-job-apply-steps').textContent).toContain('01서류전형');
    expect(screen.getByTestId('didimdol-job-apply-steps').textContent).toContain('02면접전형');
    expect(screen.getByTestId('didimdol-job-apply-documents').textContent).toContain('졸업(예정)증명서');
    expect(screen.getByTestId('didimdol-job-side-contact').textContent).toContain('인재경영팀 042-000-0000');
    for (const s of [ko.jobs.qual_note, ko.jobs.apply_desc, ko.jobs.docs_note, ko.jobs.target_unknown]) expect(page()).not.toContain(s);
    // 비어 있는 공통 우대 사항은 감춘다
    expect(screen.queryByTestId('didimdol-job-qual-preferred')).toBeNull();
    expect(screen.getAllByTestId('didimdol-job-attachment-link')).toHaveLength(1);
  });

  it('근무지 버튼으로 본원·분원 분야를 나눠 보고, 분야를 눌러 펼친다', async () => {
    t = await full();
    const tabs = screen.getAllByTestId('didimdol-job-group-tab');
    expect(tabs.map((n) => n.textContent)).toEqual(['본원(대전)2', '부산(기장)1']);
    expect(page()).toContain('모집 분야 3개');
    expect(positionNames()).toEqual(['방사선 측정 및 교정', '로봇 제어 SW']);
    expect(screen.getByTestId('didimdol-job-group-info').textContent).toContain('17개 분야 17명');
    // 접혀 있다 — 한 줄 설명과 인원만
    expect(screen.queryByTestId('didimdol-job-position-body')).toBeNull();
    expect(page()).toContain('방사선측정기 교정을 돕는 자리');

    await act(async () => { fireEvent.click(screen.getAllByTestId('didimdol-job-position-toggle')[0]); });
    const body = screen.getByTestId('didimdol-job-position-body');
    expect(body.textContent).toContain('방사선 안전관리 장비 교정 기술 획득');
    expect(body.textContent).toContain('원자력공학');
    expect(screen.getAllByTestId('didimdol-job-position-toggle')[0].getAttribute('aria-expanded')).toBe('true');

    await act(async () => { fireEvent.click(screen.getByTestId('didimdol-job-expand-all')); });
    expect(screen.getAllByTestId('didimdol-job-position-body')).toHaveLength(2);
    await act(async () => { fireEvent.click(screen.getByTestId('didimdol-job-collapse-all')); });
    expect(screen.queryByTestId('didimdol-job-position-body')).toBeNull();

    await act(async () => { fireEvent.click(tabs[1]); });
    expect(positionNames()).toEqual(['화학제품연구개발']);
    expect(screen.getByTestId('didimdol-job-group-info').textContent).toContain('부산 기장군');
  });

  it('묶음이 하나면 근무지 버튼을 그리지 않는다', async () => {
    t = await renderWith({ summary: { ...summary, groups: [summary.groups[0]], position_count: 2 }, read_at: '2026-11-29T10:00:00+09:00', attachments: [] });
    expect(screen.queryByTestId('didimdol-job-group-tabs')).toBeNull();
    expect(positionNames()).toHaveLength(2);
  });

  it('정리가 아직 없으면 정리 중 안내와 원문 확인 안내를, 원문을 못 읽었으면 원문 확인 안내를 보여 준다', async () => {
    t = await renderWith({ summary: null, summarized_at: null, read_at: '2026-11-29T10:00:00+09:00', attachments: [] });
    expect(screen.getByTestId('didimdol-job-summary-pending')).toBeTruthy();
    expect(screen.queryByTestId('didimdol-job-summary')).toBeNull();
    expect(page()).toContain(ko.jobs.apply_desc);
    t.cleanup();

    t = await renderWith(null);
    expect(screen.getByTestId('didimdol-job-content-empty')).toBeTruthy();
    expect(screen.queryByTestId('didimdol-job-summary-pending')).toBeNull();
  });
});
