/**
 * @file didimdol-interviews.test.tsx
 * @description 멘토링 「연구직 인터뷰」 — 연구자의 하루를 읽어요
 *
 * 1. 인터뷰 5편(기계·전기전자·화학·신소재·데이터 분석)은 정적 데이터 소스에 있고, 질문 4개 순서가 같다
 * 2. 목록: 카드 5장, 누르면 ?tab=interview&interview={id} 로 전문을 연다
 * 3. 전문: 질문 4개와 답이 그대로 렌더되고, 목록으로 돌아가는 버튼이 있다
 * 4. 모르는 id 나 게시판 탭에서는 전문 대신 목록
 * 5. 가상 예시라는 안내 문구는 더 쓰지 않는다
 *
 * 실제 mentoring.json 의 인터뷰 구역·데이터 소스를 그대로 DynamicRenderer 로 렌더링한다.
 *
 * @vitest-environment jsdom
 */

import React from 'react';
import { describe, it, expect, afterEach } from 'vitest';
import { createLayoutTest, screen } from '@/core/template-engine/__tests__/utils/layoutTestUtils';
import { ComponentRegistry } from '@/core/template-engine/ComponentRegistry';

import mentoring from '../../layouts/didimdol/mentoring.json';
import ko from '../../lang/partial/ko/didimdol.json';
import en from '../../lang/partial/en/didimdol.json';

const el = (tag: string) => {
  const C: React.FC<any> = ({ className, children, text, 'data-testid': testId }) =>
    React.createElement(tag, { className, 'data-testid': testId }, children ?? text);
  return C;
};
const TestImg: React.FC<any> = ({ src, alt, className }) => <img src={src} alt={alt} className={className} />;
const TestFragment: React.FC<{ children?: React.ReactNode }> = ({ children }) => <>{children}</>;

function setupRegistry(): void {
  const registry = ComponentRegistry.getInstance();
  const basic = (name: string, component: React.FC<any>) => ({ component, metadata: { name, type: 'basic' } });
  (registry as any).registry = {
    Div: basic('Div', el('div')),
    Span: basic('Span', el('span')),
    P: basic('P', el('p')),
    H2: basic('H2', el('h2')),
    H3: basic('H3', el('h3')),
    H4: basic('H4', el('h4')),
    Button: basic('Button', el('button')),
    Img: basic('Img', TestImg),
    Fragment: { component: TestFragment, metadata: { name: 'Fragment', type: 'layout' } },
  };
}

const items = (mentoring as any).data_sources.find((d: any) => d.id === 'interviews').data.items as any[];
const section = (mentoring as any).slots.content[0].children[3];

/** 실제 인터뷰 구역만 담은 레이아웃 (데이터 소스·computed 는 원본 그대로) */
function sectionLayout() {
  return {
    version: '1.0.0',
    layout_name: 'interview_section_test',
    data_sources: (mentoring as any).data_sources.filter((d: any) => d.id === 'interviews'),
    components: [section],
  };
}

async function renderWith(query: Record<string, string>) {
  setupRegistry();
  // 테스트 도구는 api 소스만 불러오고 static 소스는 건너뛴다 — 같은 정적 데이터를 initialData 로 넣는다
  // (실제 엔진은 DataSourceManager 가 static 의 data 를 그대로 돌려준다)
  const t = createLayoutTest(sectionLayout() as any, {
    queryParams: query,
    translations: { didimdol: ko },
    locale: 'ko',
    initialData: { interviews: { items } },
  });
  await t.render();
  return t;
}

describe('연구직 인터뷰 — 데이터', () => {
  it('다섯 분야 인터뷰가 있고 질문 네 개의 순서가 같다', () => {
    expect(items.map((i) => i.tag)).toEqual(['기계', '전기전자', '화학', '신소재', '데이터 분석']);
    const questions = items[0].qa.map((q: any) => q.q);
    expect(questions).toHaveLength(4);
    for (const it of items) {
      expect(it.qa.map((q: any) => q.q)).toEqual(questions);
      for (const qa of it.qa) expect(qa.a.trim().length).toBeGreaterThan(20);
      expect(it.read_min).toBeGreaterThanOrEqual(1);
      expect(it.icon).toMatch(/^\/api\/templates\/assets\/sirsoft-basic\?file=images\/didimdol\/icon-[a-z-]+\.svg$/);
    }
  });

  it('사이트 표기(정부출연연구기관)를 따르고 원문의 오타는 고쳐 둔다', () => {
    const all = JSON.stringify(items);
    expect(all).not.toMatch(/(^|[^부])출연연($|[^구])/);
    expect(all).not.toContain('밤도체');
    expect(all).toContain('위성우주탐사제어팀');
    expect(all).toContain('식물전자공학(Plantronics)');
  });

  it('가상 예시라는 안내는 쓰지 않고, 쓰는 문구 키는 ko·en 모두 있다', () => {
    for (const lang of [ko, en] as any[]) {
      expect(lang.mentoring.example_note).not.toMatch(/가상|fictional|example/i);
      for (const k of ['interview_desc', 'interview_read', 'interview_back', 'interview_source']) expect(lang.mentoring[k]).toBeTruthy();
    }
  });
});

describe('연구직 인터뷰 — 렌더링', () => {
  let t: Awaited<ReturnType<typeof renderWith>> | null = null;
  afterEach(() => {
    t?.cleanup();
    t = null;
  });

  it('목록은 카드 다섯 장이고, 카드를 누르면 그 인터뷰 전문으로 이동한다', async () => {
    t = await renderWith({ tab: 'interview' });
    expect(screen.getByTestId('interview-list')).toBeTruthy();
    expect(screen.queryByTestId('interview-article')).toBeNull();
    for (const it of items) expect(screen.getByText(it.headline)).toBeTruthy();

    const card = section.children[1].children[0];
    expect(card.actions[0]).toMatchObject({ handler: 'navigate', params: { path: '/mentoring', query: { tab: 'interview', interview: '{{iv.id}}' } } });
  });

  it('?interview=chem 이면 화학 인터뷰 전문(질문 4개·답)을 보여 준다', async () => {
    t = await renderWith({ tab: 'interview', interview: 'chem' });
    expect(screen.queryByTestId('interview-list')).toBeNull();
    const article = screen.getByTestId('interview-article');
    const chem = items.find((i) => i.id === 'chem');
    expect(article.textContent).toContain(chem.headline);
    expect(article.textContent).toContain('한국화학연구원 · 고기능고분자연구센터');
    expect(article.textContent).toContain('Q1. 어떤 업무를 하고 계신가요?');
    expect(article.textContent).toContain('Q4. 정부출연연구기관을 목표로 하는 학부생에게 한마디');
    expect(article.textContent).toContain('고방열 복합소재 개발');
    expect(screen.getByTestId('interview-back')).toBeTruthy();
  });

  it('데이터 분석 인터뷰는 한국과학기술정보연구원(KISTI) 연구원의 이야기다', async () => {
    t = await renderWith({ tab: 'interview', interview: 'data' });
    const article = screen.getByTestId('interview-article');
    expect(article.textContent).toContain('한국과학기술정보연구원(KISTI) · 기계공학·데이터 분석 전공');
    expect(article.textContent).toContain('에이전트형 서비스(agentic service)');
  });

  it('모르는 id 이면 목록을, 게시판 탭이면 인터뷰 구역 자체를 보여 주지 않는다', async () => {
    t = await renderWith({ tab: 'interview', interview: 'nope' });
    expect(screen.getByTestId('interview-list')).toBeTruthy();
    t.cleanup();
    t = await renderWith({ interview: 'chem' });
    expect(screen.queryByTestId('interview-article')).toBeNull();
    expect(screen.queryByTestId('interview-list')).toBeNull();
  });
});
