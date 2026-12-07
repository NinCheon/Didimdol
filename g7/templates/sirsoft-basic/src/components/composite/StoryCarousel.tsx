/**
 * StoryCarousel — 이야기 카드를 한 장씩 자동으로 넘겨 보여 주는 슬라이드
 *
 * 홈의 「연구라는 일, 그 안의 하루」에서 연구직 인터뷰를 차례로 보여 준다. 카드를 누르면 그 이야기(path·query)로 간다.
 *
 * - interval(기본 6초)마다 다음 카드로 넘어간다. 마우스를 올리거나 키보드로 안에 들어와 있으면 멈춘다.
 * - 운영체제의 「움직임 줄이기」를 켠 사용자에게는 자동으로 넘기지 않는다 (점·이전/다음 버튼으로만).
 * - 화면이 가려져 있으면(다른 탭) 넘기지 않는다.
 * - 이미지가 AI 로 만든 연출 이미지라면 imageNote 로 그 사실을 이미지 위에 적는다.
 *
 * @example
 * { "type": "composite", "name": "StoryCarousel", "props": {
 *     "items": "{{homeStories?.items ?? []}}", "label": "$t:didimdol.home.stories_title",
 *     "imageNote": "$t:didimdol.home.story_ai_note", "readLabel": "$t:didimdol.home.story_read" } }
 */
import React, { useCallback, useEffect, useRef, useState } from 'react';
import { Div } from '../basic/Div';
import { Button } from '../basic/Button';
import { Img } from '../basic/Img';
import { Span } from '../basic/Span';
import type { EditorAttrs } from '../../types';

const G7Core = () => (window as any).G7Core;

export interface StoryItem {
  id: string;
  tag?: string;
  title: string;
  meta?: string;
  image?: string;
  alt?: string;
  path: string;
  query?: Record<string, string>;
}

export interface StoryCarouselProps {
  items?: StoryItem[];
  /** 자동으로 넘기는 간격 (밀리초, 최소 2초) */
  interval?: number;
  /** 영역 이름 (화면 읽기 프로그램) */
  label?: string;
  /** 이미지 위에 붙이는 안내 (예: AI 생성 이미지) */
  imageNote?: string;
  /** 카드 아래 「읽기」 문구 */
  readLabel?: string;
  prevLabel?: string;
  nextLabel?: string;
  className?: string;
  id?: string;
  editorAttrs?: EditorAttrs;
}

function prefersReducedMotion(): boolean {
  try {
    return !!window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
  } catch {
    return false;
  }
}

export const StoryCarousel: React.FC<StoryCarouselProps> = ({
  items = [],
  interval = 6000,
  label,
  imageNote,
  readLabel,
  prevLabel = '이전 이야기',
  nextLabel = '다음 이야기',
  className = '',
  id,
  editorAttrs,
}) => {
  const list = Array.isArray(items) ? items.filter((it) => it && it.title) : [];
  const count = list.length;
  const [index, setIndex] = useState(0);
  const [hovered, setHovered] = useState(false);
  const [focused, setFocused] = useState(false);
  const reduced = useRef(prefersReducedMotion());

  // 항목 수가 줄면 범위 안으로
  useEffect(() => {
    if (index >= count && count > 0) setIndex(0);
  }, [count, index]);

  const go = useCallback((next: number) => {
    if (count === 0) return;
    setIndex(((next % count) + count) % count);
  }, [count]);

  useEffect(() => {
    if (count < 2 || hovered || focused || reduced.current) return undefined;
    const ms = Math.max(2000, Number(interval) || 6000);
    const timer = window.setInterval(() => {
      if (typeof document !== 'undefined' && document.hidden) return;
      setIndex((i) => (i + 1) % count);
    }, ms);
    return () => window.clearInterval(timer);
  }, [count, hovered, focused, interval]);

  const open = useCallback((item: StoryItem) => {
    G7Core()?.dispatch?.({ handler: 'navigate', params: { path: item.path, ...(item.query ? { query: item.query } : {}) } });
  }, []);

  if (count === 0) return null;
  const item = list[Math.min(index, count - 1)];

  return (
    <Div
      id={id}
      {...editorAttrs}
      className={`flex w-full flex-col gap-3 ${className}`}
      role="region"
      aria-roledescription="carousel"
      aria-label={label}
      data-testid="story-carousel"
      onMouseEnter={() => setHovered(true)}
      onMouseLeave={() => setHovered(false)}
      onFocus={() => setFocused(true)}
      onBlur={(e: React.FocusEvent<HTMLDivElement>) => {
        if (!e.currentTarget.contains(e.relatedTarget as Node | null)) setFocused(false);
      }}
    >
      <Button
        type="button"
        className="flex w-full flex-col overflow-hidden rounded-[20px] border border-didim-line bg-white text-left hover:border-didim-green dark:border-gray-700 dark:bg-gray-900 dark:hover:border-emerald-400 sm:flex-row cursor-pointer"
        onClick={() => open(item)}
        aria-roledescription="slide"
        aria-label={`${index + 1} / ${count}: ${item.title}`}
        data-testid="story-carousel-card"
        data-story-id={item.id}
      >
        {item.image && (
          <Div className="relative h-[200px] w-full shrink-0 sm:h-[260px] sm:w-[300px] lg:w-[360px]">
            <Img className="size-full object-cover" src={item.image} alt={item.alt ?? ''} />
            {imageNote && (
              <Span className="absolute bottom-2 left-2 rounded-full bg-black/55 px-2 py-0.5 text-[10px] text-white">{imageNote}</Span>
            )}
          </Div>
        )}
        <Div className="flex flex-1 flex-col justify-center gap-3 p-6 leading-[1.65] tracking-[-0.4px] lg:p-8">
          {item.tag && <Span className="text-[12px] font-bold text-didim-green dark:text-emerald-400">{item.tag}</Span>}
          <Span className="break-keep text-[19px] font-bold leading-[1.5] text-didim-ink dark:text-white lg:text-[24px]">{item.title}</Span>
          {item.meta && <Span className="break-keep text-[13px] text-didim-muted dark:text-gray-400">{item.meta}</Span>}
          {readLabel && <Span className="text-[13px] font-bold text-didim-green dark:text-emerald-400">{readLabel}</Span>}
        </Div>
      </Button>
      {count > 1 && (
        <Div className="flex w-full items-center justify-between gap-3">
          <Div className="flex items-center gap-2" role="group" aria-label={label}>
            {list.map((it, i) => (
              <Button
                key={it.id}
                type="button"
                className={`h-2 rounded-full transition-all cursor-pointer ${i === index ? 'w-6 bg-didim-green dark:bg-emerald-400' : 'w-2 bg-didim-line dark:bg-gray-600'}`}
                aria-label={`${i + 1} / ${count}: ${it.title}`}
                aria-current={i === index ? 'true' : undefined}
                onClick={() => go(i)}
                data-testid="story-carousel-dot"
              />
            ))}
          </Div>
          <Div className="flex items-center gap-2">
            <Button type="button" className="flex size-9 items-center justify-center rounded-full border border-didim-line text-didim-ink hover:bg-didim-mist dark:border-gray-600 dark:text-white dark:hover:bg-gray-800 cursor-pointer" aria-label={prevLabel} onClick={() => go(index - 1)} data-testid="story-carousel-prev">‹</Button>
            <Button type="button" className="flex size-9 items-center justify-center rounded-full border border-didim-line text-didim-ink hover:bg-didim-mist dark:border-gray-600 dark:text-white dark:hover:bg-gray-800 cursor-pointer" aria-label={nextLabel} onClick={() => go(index + 1)} data-testid="story-carousel-next">›</Button>
          </Div>
        </Div>
      )}
    </Div>
  );
};

export default StoryCarousel;
