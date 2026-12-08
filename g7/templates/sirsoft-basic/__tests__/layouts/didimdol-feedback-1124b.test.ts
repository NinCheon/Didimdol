/**
 * @file didimdol-feedback-1124b.test.ts
 * @description 사용자 피드백 반영 (2026-11-24 두 번째) 구조 회귀 테스트
 *
 * 1. 연구직 인터뷰 — 데이터 분석은 KISTI 연구원, 다른 인터뷰만큼 길게
 * 2. 마이페이지 — AI 직무검사 결과 카드
 * 3. 채용공고 — 지난 공고까지(접수 중 먼저) + 쪽 이동, 필터를 바꾸면 1쪽으로
 * 4. 공고 상세 — 원문 본문·첨부 글자, 링크는 주소가 있을 때만
 * 5. 멘토링 게시판 — 비공개 질문 (작성 토글 · 목록 배지 · 상세 안내)
 * 6. 자기상태표 — 포트폴리오 먼저, 다음에 할게요, 메모 미리 채우기
 */
import { describe, it, expect } from 'vitest';
import fs from 'node:fs';
import path from 'node:path';

import mentoring from '../../layouts/didimdol/mentoring.json';
import interviewsLayout from '../../layouts/didimdol/interviews.json';
import mentoringWrite from '../../layouts/didimdol/mentoring_write.json';
import mentoringDetail from '../../layouts/didimdol/mentoring_detail.json';
import mypageProfile from '../../layouts/mypage/profile.json';
import mypageView from '../../layouts/partials/mypage/profile/_view.json';
import jobs from '../../layouts/didimdol/jobs.json';
import jobDetail from '../../layouts/didimdol/job_detail.json';
import profile from '../../layouts/didimdol/profile.json';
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
const allKeysExist = (layout: any, section: string) => {
  const used = new Set<string>();
  walk(layout, (n) => {
    for (const v of [n.text, ...Object.values(n.props ?? {})]) {
      if (typeof v === 'string') for (const m of v.matchAll(new RegExp('\\$t:didimdol\\.' + section + '\\.([a-z_0-9]+)', 'g'))) used.add(m[1]);
    }
  });
  for (const k of used) {
    expect((ko as any)[section][k], `ko ${section}.${k}`).toBeTruthy();
    expect((en as any)[section][k], `en ${section}.${k}`).toBeTruthy();
  }
};

describe('표현식 괄호', () => {
  it('바꾼 레이아웃의 모든 {{ }} 표현식이 닫혀 있다', () => {
    for (const [name, layout] of Object.entries({ mentoring, interviewsLayout, mentoringWrite, mentoringDetail, mypageProfile, mypageView, jobs, jobDetail, profile })) {
      walk(layout, (n) => {
        for (const v of Object.values(n)) {
          if (typeof v !== 'string' || !v.includes('{{')) continue;
          expect((v.match(/\{\{/g) ?? []).length, `${name}: ${v.slice(0, 80)}`).toBe((v.match(/\}\}/g) ?? []).length);
        }
      });
    }
  });
});

describe('연구직 인터뷰 — 데이터 분석', () => {
  it('KISTI 연구원 인터뷰이고 다른 인터뷰만큼 길다', () => {
    const items = (interviewsLayout as any).data_sources.find((d: any) => d.id === 'interviews').data.items;
    const data = items.find((i: any) => i.id === 'data');
    expect(data.institute).toBe('한국과학기술정보연구원(KISTI)');
    const len = (it: any) => it.qa.reduce((n: number, q: any) => n + q.a.length, 0);
    expect(len(data)).toBeGreaterThan(900);
    expect(data.qa[0].a).toContain('에이전트형 서비스(agentic service)');
  });
});

describe('채용공고 — 지난 공고와 쪽 이동', () => {
  it('지난 공고까지 요청하고 쪽 번호를 넘긴다', () => {
    const ds = (jobs as any).data_sources[0];
    expect(ds.params).toMatchObject({ include_closed: 1, page: '{{query.page ?? 1}}' });
    const pager = byTestId(jobs, 'didimdol-jobs-pager');
    expect(pager.if).toContain('last_page');
    for (const id of ['didimdol-jobs-prev', 'didimdol-jobs-next']) {
      const a = byTestId(jobs, id).actions[0];
      expect(a.params).toMatchObject({ path: '/jobs', mergeQuery: true });
      expect(a.params.query.page).toContain('current_page');
    }
  });

  it('필터·검색·정렬을 바꾸는 이동은 1쪽으로 돌아간다', () => {
    walk(jobs, (n) => {
      for (const a of n.actions ?? []) {
        if (a.handler !== 'navigate' || a.params?.path !== '/jobs' || !a.params?.mergeQuery) continue;
        const q = a.params.query ?? {};
        expect('page' in q, JSON.stringify(q)).toBe(true);
      }
    });
  });
});

describe('공고 상세 — AI 정리 내용', () => {
  const S = 'internship?.data?.content?.summary';
  it('원문 글자 대신 AI 정리를 보여 주고, 첨부는 이름과 링크만 (링크는 주소가 있을 때만)', () => {
    const text = JSON.stringify(jobDetail);
    // 기계적으로 뽑은 원문 글자(본문·첨부 text)는 더 이상 화면에 싣지 않는다
    expect(text).not.toContain('content?.body');
    expect(text).not.toContain('att.text');
    const sec = byTestId(jobDetail, 'didimdol-job-content');
    expect(byTestId(sec, 'didimdol-job-summary').if).toBe(`{{!!${S}}}`);
    expect(byTestId(sec, 'didimdol-job-summary-pending').if).toBe(`{{!!internship?.data?.content && !${S}}}`);
    const att = byTestId(sec, 'didimdol-job-attachment');
    expect(att.iteration.source).toBe('{{internship?.data?.content?.attachments ?? []}}');
    const link = byTestId(att, 'didimdol-job-attachment-link');
    expect(link.if).toBe('{{!!att.url}}');
    expect(link.props).toMatchObject({ target: '_blank', rel: 'noopener noreferrer' });
    expect(JSON.stringify(att)).toContain("att.status === 'skipped_form'");
    expect(byTestId(sec, 'didimdol-job-content-empty').if).toBe('{{!internship?.data?.content}}');
    allKeysExist(jobDetail, 'jobs');
  });

  it('위쪽 공고 요약·지원 자격·지원 방법은 정리가 있으면 정리로 채우고, 없을 때만 원문 확인 안내를 둔다', () => {
    expect(byTestId(jobDetail, 'didimdol-job-highlight').iteration.source).toBe(`{{${S}?.highlights ?? []}}`);
    expect(byTestId(jobDetail, 'didimdol-job-overview').if).toBe(`{{!!${S}?.overview}}`);
    expect(byTestId(jobDetail, 'didimdol-job-qual-education').if).toBe(`{{!!${S}?.education}}`);
    for (const id of ['didimdol-job-apply-steps', 'didimdol-job-apply-documents', 'didimdol-job-apply-how', 'didimdol-job-side-contact']) byTestId(jobDetail, id);
    // 정리가 없을 때만 보이는 원문 확인 안내
    const gated: string[] = [];
    walk(jobDetail, (n) => { if (n.if === `{{!${S}}}`) gated.push(JSON.stringify(n)); });
    for (const key of ['qual_note', 'apply_desc', 'docs_note', 'step1']) {
      expect(gated.some((g) => g.includes(`$t:didimdol.jobs.${key}"`)), key).toBe(true);
    }
  });

  it('근무지 묶음은 버튼으로 고르고, 분야는 눌러서 펼친다', () => {
    const tab = byTestId(jobDetail, 'didimdol-job-group-tab');
    expect(tab.props.type).toBe('button');
    expect(tab.iteration).toMatchObject({ source: `{{${S}?.groups ?? []}}`, item_var: 'grp' });
    expect(tab.actions[0]).toMatchObject({ handler: 'setState', params: { target: 'local', jobGroup: '{{grpIndex}}', openPos: [] } });
    expect(byTestId(jobDetail, 'didimdol-job-group-tabs').if).toBe(`{{(${S}?.groups ?? []).length > 1}}`);
    const pos = byTestId(jobDetail, 'didimdol-job-summary-position');
    expect(pos.iteration.source).toBe(`{{${S}?.groups?.[(_local.jobGroup ?? 0)]?.positions ?? []}}`);
    const toggle = byTestId(pos, 'didimdol-job-position-toggle');
    expect(toggle.props.type).toBe('button');
    expect(toggle.actions[0].params.openPos).toContain('.includes(posIndex)');
    expect(byTestId(pos, 'didimdol-job-position-body').if).toBe('{{(_local.openPos ?? []).includes(posIndex)}}');
  });
});

describe('멘토링 게시판 — 비공개 질문', () => {
  it('글쓰기에서 비공개로 올릴 수 있다', () => {
    const cb = byTestId(mentoringWrite, 'didimdol-write-secret-checkbox');
    expect(cb.actions[0].params).toMatchObject({ target: 'local', 'form.is_secret': '{{$event.target.checked}}' });
    let body: any;
    walk(mentoringWrite, (n) => { if (n.handler === 'apiCall' && n.params?.method === 'POST') body = n.params.body; });
    expect(body.is_secret).toBe('{{!!_local.form?.is_secret}}');
    expect(body.title).toBeDefined();
  });

  it('목록은 제목을 그대로 보이고 비공개 배지·안내만 더하며, 상세는 볼 수 없을 때 안내한다', () => {
    expect(byTestId(mentoring, 'didimdol-mentoring-secret-badge').if).toBe('{{!!p.is_secret}}');
    const s = JSON.stringify(mentoring);
    expect(s).toContain('"text":"{{p.title}}"');
    expect(s).toContain('$t:didimdol.mentoring.secret_preview');
    expect(byTestId(mentoringDetail, 'didimdol-mentoring-secret-locked').if).toBe('{{!!mpost?.data?.is_secret && mpost?.data?.content == null}}');
    for (const l of [mentoring, mentoringWrite, mentoringDetail]) allKeysExist(l, 'mentoring');
  });
});

describe('자기상태표 — 포트폴리오 먼저', () => {
  const ids = () => (profile as any).slots.content[0].children.map((c: any) => c.props?.['data-testid'] ?? null);

  it('포트폴리오 → (잠금 안내) → 메모 순서이고 AI 자기상태표는 없으며, 다음에 할게요로 넘어갈 수 있다', () => {
    const c = (profile as any).slots.content[0].children;
    const order = ids();
    expect(order.indexOf('didimdol-portfolio')).toBeLessThan(order.indexOf('didimdol-steps-locked'));
    const hasId = (x: any, id: string) => { let f = false; walk(x, (n) => { if (n.props?.['data-testid'] === id) f = true; }); return f; };
    const memoIdx = c.findIndex((x: any) => hasId(x, 'didimdol-memo-head'));
    expect(memoIdx).toBeGreaterThan(order.indexOf('didimdol-steps-locked'));
    expect(order).not.toContain('didimdol-ai-status');
    const open = c[memoIdx].if;
    expect(byTestId(profile, 'didimdol-steps-locked').if).toBe('{{!(' + open.slice(2, -2) + ')}}');
    for (const cond of ['portfolio?.data?.portfolio', '_global.didimdolPortfolioSkipped', 'profile?.data?.interest_note']) expect(open).toContain(cond);
    expect(open).not.toContain('didimdolStatus');
    const skip = byTestId(profile, 'didimdol-portfolio-skip').actions[0].actions;
    expect(skip[0].params).toMatchObject({ target: 'global', didimdolPortfolioSkipped: true });
  });

  it('포트폴리오 정리에 성공하면 비어 있는 메모 칸만 서버가 채운 값으로 채운다', () => {
    let succ: any[] = [];
    walk(profile, (n) => { if (n.handler === 'apiCall' && n.target === '/api/modules/sirsoft-jobfit/me/jobfit/portfolio' && n.params?.method === 'POST') succ = n.onSuccess; });
    const fill = succ.find((a) => a.params?.['profileForm.experience_note']);
    expect(fill.params['profileForm.experience_note']).toBe("{{(_local.profileForm?.experience_note ?? '').trim() !== '' ? _local.profileForm.experience_note : (response.data?.prefilled?.experience_note ?? '')}}");
    expect(succ.findIndex((a) => a === fill)).toBeLessThan(succ.findIndex((a) => a.handler === 'refetchDataSource'));
    allKeysExist(profile, 'engine');
  });

  it('새로 쓴 클래스가 빌드 safelist 에 있다', () => {
    const safelist = fs.readFileSync(path.resolve(__dirname, '../../src/styles/safelist.txt'), 'utf8');
    for (const c of ['accent-didim-green', 'max-h-[520px]', 'leading-[1.8]']) expect(safelist).toContain(c);
  });
});

import home from '../../layouts/didimdol/home.json';

describe('홈 — 연구라는 일, 그 안의 하루', () => {
  it('실제 연구직 인터뷰 5편을 같은 순서·내용으로 돌려 보여 주고, 누르면 그 인터뷰로 간다', () => {
    let carousel: any;
    walk(home, (n) => { if (n.name === 'StoryCarousel') carousel = n; });
    const stories = carousel.props.items;
    const interviews = (interviewsLayout as any).data_sources.find((d: any) => d.id === 'interviews').data.items;
    expect(stories.map((s: any) => s.id)).toEqual(interviews.map((i: any) => i.id));
    stories.forEach((s: any, k: number) => {
      const iv = interviews[k];
      expect(s.title).toBe(iv.headline);
      expect(s.tag).toBe(iv.tag);
      expect(s.meta.startsWith(iv.institute || iv.team)).toBe(true);
      expect(s).toMatchObject({ path: '/interviews', query: { interview: iv.id }, href: `/interviews?interview=${iv.id}` });
      expect(s.alt).toContain('AI 생성 이미지');
      const file = s.image.split('file=')[1];
      for (const dir of ['public', 'dist']) expect(fs.existsSync(path.resolve(__dirname, `../../${dir}/${file}`)), `${dir}/${file}`).toBe(true);
    });
    expect(carousel.props.imageNote).toBe('$t:didimdol.home.story_ai_note');
    expect(JSON.stringify(home)).not.toMatch(/interview-(energy|robot)\.jpg|home\.story[12]_/);
    allKeysExist(home, 'home');
  });
});
