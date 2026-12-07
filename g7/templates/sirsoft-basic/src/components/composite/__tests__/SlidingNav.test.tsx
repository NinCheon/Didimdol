// @vitest-environment jsdom
/**
 * SlidingNav — 슬라이딩 언더라인 내비게이션
 *
 * 1. 현재 경로에 맞는 항목이 활성(aria-current=page)이 된다 (match·exact 포함)
 * 2. 밑줄이 활성 항목의 측정 위치·폭으로 놓인다
 * 3. 클릭하면 경로가 바뀌기 전에 밑줄·활성 표시가 먼저 옮겨지고, navigate 가 요청된다
 */
import React from 'react';
import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest';
import { render, screen, fireEvent, cleanup, act } from '@testing-library/react';
import { SlidingNav } from '../SlidingNav';

const items = [
  { key: 'home', label: '홈', path: '/', exact: true, testId: 'nav-home' },
  { key: 'explore', label: '직무 탐색', path: '/jobfit', match: ['/jobfit', '/jobs'], testId: 'nav-explore' },
  { key: 'care', label: '마음·몸 돌봄', path: '/care', testId: 'nav-care' },
];

const layout: Record<string, { left: number; width: number }> = {
  '홈': { left: 0, width: 20 },
  '직무 탐색': { left: 48, width: 60 },
  '마음·몸 돌봄': { left: 136, width: 80 },
};

describe('SlidingNav', () => {
  let dispatch: ReturnType<typeof vi.fn>;

  beforeEach(() => {
    dispatch = vi.fn();
    (window as any).G7Core = { dispatch };
    Object.defineProperty(HTMLElement.prototype, 'offsetLeft', {
      configurable: true,
      get() { return layout[this.textContent ?? '']?.left ?? 0; },
    });
    Object.defineProperty(HTMLElement.prototype, 'offsetWidth', {
      configurable: true,
      get() { return layout[this.textContent ?? '']?.width ?? 0; },
    });
  });

  afterEach(() => {
    cleanup();
    delete (window as any).G7Core;
  });

  it('하위 경로와 match 경로도 활성으로 본다', () => {
    window.history.pushState({}, '', '/jobs/eco-materials');
    render(<SlidingNav items={items} currentPath="/jobs/eco-materials" navKey="t1" />);
    expect(screen.getByTestId('nav-explore')).toHaveAttribute('aria-current', 'page');
    expect(screen.getByTestId('nav-home')).not.toHaveAttribute('aria-current');
  });

  it('홈은 exact 라서 다른 경로에서 활성이 되지 않는다', () => {
    window.history.pushState({}, '', '/care');
    render(<SlidingNav items={items} currentPath="/care" navKey="t2" />);
    expect(screen.getByTestId('nav-home')).not.toHaveAttribute('aria-current');
    expect(screen.getByTestId('nav-care')).toHaveAttribute('aria-current', 'page');
  });

  it('밑줄이 활성 항목의 위치·폭으로 놓인다', () => {
    window.history.pushState({}, '', '/jobfit');
    render(<SlidingNav items={items} currentPath="/jobfit" navKey="t3" />);
    const bar = screen.getByTestId('sliding-nav-indicator');
    expect(bar.style.width).toBe('60px');
    expect(bar.style.transform).toBe('translateX(48px)');
  });

  it('클릭 즉시 밑줄을 옮기고 navigate 를 요청한다', () => {
    window.history.pushState({}, '', '/');
    render(<SlidingNav items={items} currentPath="/" navKey="t4" />);
    fireEvent.click(screen.getByTestId('nav-care'));
    expect(screen.getByTestId('nav-care')).toHaveAttribute('aria-current', 'page');
    expect(screen.getByTestId('sliding-nav-indicator').style.transform).toBe('translateX(136px)');
    expect(dispatch).toHaveBeenCalledWith({ handler: 'navigate', params: { path: '/care' } });
  });

  it('레이아웃이 넘긴 currentPath 가 낡아도 실제 주소 변경을 따라간다 (SPA 이동)', async () => {
    const { installRoutePathSync } = await import('../../../support/routePathSync');
    installRoutePathSync();
    window.history.pushState({}, '', '/jobfit');
    render(<SlidingNav items={items} currentPath="/jobfit" navKey="t6" />);
    expect(screen.getByTestId('nav-explore')).toHaveAttribute('aria-current', 'page');
    act(() => { window.history.pushState({}, '', '/care'); });
    expect(screen.getByTestId('nav-care')).toHaveAttribute('aria-current', 'page');
    act(() => { window.history.pushState({}, '', '/'); });
  });

  it('활성 항목이 없으면 밑줄을 그리지 않는다', () => {
    window.history.pushState({}, '', '/login');
    render(<SlidingNav items={items} currentPath="/login" navKey="t5" />);
    expect(screen.queryByTestId('sliding-nav-indicator')).toBeNull();
  });
});
