// @vitest-environment jsdom
/**
 * StoryCarousel — 자동 넘김 · 멈춤 · 움직임 줄이기 · 점/이전/다음 · 카드 누르면 그 이야기로 이동
 */
import React from 'react';
import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { render, screen, fireEvent, act, cleanup } from '@testing-library/react';
import { StoryCarousel } from '../StoryCarousel';

const items = ['mech', 'elec', 'chem'].map((id, i) => ({
  id, tag: `분야${i}`, title: `제목 ${id}`, meta: `기관 ${id}`, image: `/img/${id}.jpg`, alt: `alt ${id}`,
  path: '/mentoring', query: { tab: 'interview', interview: id },
}));
const current = () => screen.getByTestId('story-carousel-card').getAttribute('data-story-id');

describe('StoryCarousel', () => {
  let dispatch: ReturnType<typeof vi.fn>;
  beforeEach(() => {
    vi.useFakeTimers();
    dispatch = vi.fn();
    (window as any).G7Core = { dispatch };
    (window as any).matchMedia = vi.fn().mockReturnValue({ matches: false });
  });
  afterEach(() => {
    cleanup();
    vi.useRealTimers();
    delete (window as any).G7Core;
  });

  it('간격마다 다음 카드로 넘어가고 끝에서 처음으로 돌아간다', () => {
    render(<StoryCarousel items={items} interval={3000} imageNote="AI 생성 이미지" />);
    expect(current()).toBe('mech');
    expect(screen.getByText('AI 생성 이미지')).toBeTruthy();
    act(() => { vi.advanceTimersByTime(3000); });
    expect(current()).toBe('elec');
    act(() => { vi.advanceTimersByTime(6000); });
    expect(current()).toBe('mech');
  });

  it('마우스를 올리면 멈추고, 떼면 다시 넘어간다', () => {
    render(<StoryCarousel items={items} interval={3000} />);
    fireEvent.mouseEnter(screen.getByTestId('story-carousel'));
    act(() => { vi.advanceTimersByTime(9000); });
    expect(current()).toBe('mech');
    fireEvent.mouseLeave(screen.getByTestId('story-carousel'));
    act(() => { vi.advanceTimersByTime(3000); });
    expect(current()).toBe('elec');
  });

  it('움직임 줄이기를 켠 사용자에게는 자동으로 넘기지 않는다', () => {
    (window as any).matchMedia = vi.fn().mockReturnValue({ matches: true });
    render(<StoryCarousel items={items} interval={3000} />);
    act(() => { vi.advanceTimersByTime(12000); });
    expect(current()).toBe('mech');
    fireEvent.click(screen.getByTestId('story-carousel-next'));
    expect(current()).toBe('elec');
  });

  it('점·이전 버튼으로 옮기고, 카드를 누르면 그 이야기로 이동한다', () => {
    render(<StoryCarousel items={items} />);
    fireEvent.click(screen.getAllByTestId('story-carousel-dot')[2]);
    expect(current()).toBe('chem');
    fireEvent.click(screen.getByTestId('story-carousel-prev'));
    expect(current()).toBe('elec');
    fireEvent.click(screen.getByTestId('story-carousel-card'));
    expect(dispatch).toHaveBeenCalledWith({ handler: 'navigate', params: { path: '/mentoring', query: { tab: 'interview', interview: 'elec' } } });
  });

  it('항목이 없으면 아무것도 그리지 않고, 하나면 버튼을 두지 않는다', () => {
    const { container } = render(<StoryCarousel items={[]} />);
    expect(container.innerHTML).toBe('');
    cleanup();
    render(<StoryCarousel items={[items[0]]} />);
    expect(screen.queryByTestId('story-carousel-next')).toBeNull();
  });
});
