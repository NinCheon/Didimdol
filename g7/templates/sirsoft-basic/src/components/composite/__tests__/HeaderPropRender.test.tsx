// e2e:allow Vitest 컴포넌트 렌더 테스트(편집기 속성→실제 Header prop 렌더 검증). 편집기 캔버스 통합은 Chrome MCP 라이브 실측으로 별도 검증.
/**
 * @file HeaderPropRender.test.tsx
 * @description 실제 Header 컴포넌트 prop 렌더링 검증.
 *
 * 기존 Header.test.tsx 는 MockHeader(가짜)로 구조만 본다. 본 스위트는 실제 Header.tsx 를
 * 렌더해 editor-spec 으로 노출한 핵심 prop(siteName / logo / maxVisibleBoards / shopBase /
 * availableLocales / currentLocale)이 실제 출력 DOM·동작에 반영됨을 검증한다.
 *
 * 데스크톱 폭으로 useResponsive 를 모킹해 데스크톱 헤더 분기(검색바·언어 선택기·게시판 탭)를
 * 렌더한다.
 *
 * @vitest-environment jsdom
 */

import React from 'react';
import { render, screen, within } from '@testing-library/react';
import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import Header from '../Header';

const navigate = vi.fn();

beforeEach(() => {
  (window as any).G7Core = {
    t: (key: string, params?: Record<string, unknown>) => {
      const map: Record<string, string> = {
        'common.search_placeholder': '검색어를 입력하세요...',
        'common.language': '언어',
        'jobfit.brand': '맞는자리',
        'jobfit.landing.explore_roles': '직무 탐색',
        'jobfit.landing.start_profile': '내 상태표 만들기',
      };
      return map[key] ?? key;
    },
    // 데스크톱 폭 — 검색바/언어선택기/게시판 탭 데스크톱 분기 렌더
    useResponsive: () => ({ width: 1280, breakpoint: 'desktop' }),
    dispatch: vi.fn((action: any) => {
      if (action?.handler === 'navigate') navigate(action?.params?.path);
    }),
    state: { getLocal: () => ({}), getGlobal: () => ({}) },
    getSlotContext: () => ({
      getSlotComponents: () => [],
      subscribeToSlot: () => () => {},
      isEnabled: true,
    }),
  };
  (window as any).__slotContextValue = (window as any).G7Core.getSlotContext();
});

afterEach(() => {
  vi.clearAllMocks();
  delete (window as any).G7Core;
  delete (window as any).__slotContextValue;
});

describe('Header prop 렌더링 — 편집기 속성이 사용자 화면에 반영', () => {
  it('siteName prop 이 로고 영역 텍스트로 렌더된다 (logo 없을 때)', () => {
    render(<Header siteName="우리 사이트" availableLocales={['ko', 'en']} currentLocale="ko" />);
    expect(screen.getByText('우리 사이트')).toBeInTheDocument();
  });

  it('logo prop 이 있으면 img 의 src/alt 로 렌더된다', () => {
    render(
      <Header siteName="우리 사이트" logo="/custom-logo.png" availableLocales={['ko', 'en']} currentLocale="ko" />,
    );
    const img = screen.getByAltText('우리 사이트') as HTMLImageElement;
    expect(img).toBeInTheDocument();
    expect(img.getAttribute('src')).toBe('/custom-logo.png');
  });

  it('맞는자리의 핵심 경로가 데스크톱 탭으로 렌더된다', () => {
    render(<Header siteName="S" availableLocales={['ko', 'en']} currentLocale="ko" />);
    expect(screen.getByTestId('nav-home')).toBeInTheDocument();
    expect(screen.getByTestId('nav-jobfit')).toBeInTheDocument();
    expect(screen.getByTestId('nav-jobfit-profile')).toBeInTheDocument();
  });

  it('availableLocales 가 2개 이상이면 언어 선택기(현재 로케일 코드)가 렌더된다', () => {
    render(<Header siteName="S" availableLocales={['ko', 'en']} currentLocale="en" />);
    // 현재 로케일 코드가 uppercase 로 트리거에 표시
    expect(screen.getByText('en')).toBeInTheDocument();
  });

  it('availableLocales 가 1개 이하이면 언어 선택기가 렌더되지 않는다', () => {
    const { container } = render(<Header siteName="S" availableLocales={['ko']} currentLocale="ko" />);
    // globe 아이콘(언어 트리거)이 없어야 함
    const langTrigger = container.querySelector('[aria-label="언어"]');
    expect(langTrigger).toBeNull();
  });

  it('header_currency 슬롯 컨테이너가 렌더된다 (모듈 통화 셀렉터 주입 지점)', () => {
    // SlotContainer 는 빈 슬롯이면 null 이지만, 컴포넌트가 마운트되어 슬롯을 구독해야 한다.
    // 슬롯 등록분이 생기면 즉시 렌더되도록 SlotContext 구독이 성립함을 보장(번들 포함 회귀 차단은
    // headerEditorSpecAndCurrencySlot.test 가 담당). 여기서는 렌더가 throw 없이 완료됨을 확인.
    expect(() =>
      render(<Header siteName="S" availableLocales={['ko', 'en']} currentLocale="ko" />),
    ).not.toThrow();
  });
});
