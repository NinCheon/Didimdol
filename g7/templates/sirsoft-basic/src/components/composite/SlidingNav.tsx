import React, { useCallback, useEffect, useLayoutEffect, useMemo, useRef, useState } from 'react';
import { Nav } from '../basic/Nav';
import { Button } from '../basic/Button';
import { Span } from '../basic/Span';
import type { EditorAttrs } from '../../types';
import { onRoutePathChange } from '../../support/routePathSync';

export interface SlidingNavItem {
  /** 항목 고유 키 */
  key: string;
  /** 표시 문구 ($t: 번역 키 사용 가능) */
  label: string;
  /** 이동할 경로 */
  path: string;
  /** 활성으로 볼 경로 목록 (미지정 시 path). 하위 경로(/path/...)도 활성으로 본다 */
  match?: string[];
  /** true 면 match 경로와 정확히 같을 때만 활성 */
  exact?: boolean;
  /** 테스트·자동화용 data-testid */
  testId?: string;
}

export interface SlidingNavProps {
  items: SlidingNavItem[];
  /** 현재 경로 — 레이아웃에서 "{{route.path}}" 로 넘긴다 */
  currentPath?: string;
  /** 같은 navKey 를 쓰는 SlidingNav 끼리 마지막 밑줄 위치를 공유한다 (화면 전환 후에도 이어서 미끄러지도록) */
  navKey?: string;
  className?: string;
  itemClassName?: string;
  activeItemClassName?: string;
  inactiveItemClassName?: string;
  indicatorClassName?: string;
  ariaLabel?: string;
  style?: React.CSSProperties;
  id?: string;
  editorAttrs?: EditorAttrs;
}

type Pos = { left: number; width: number };

/** 화면 전환으로 컴포넌트가 다시 마운트돼도 직전 위치에서 이어서 움직이도록 보관 */
const lastPositions = new Map<string, Pos>();

const navigate = (path: string) => {
  (window as any).G7Core?.dispatch?.({ handler: 'navigate', params: { path } });
};

const isActive = (item: SlidingNavItem, path: string): boolean => {
  const targets = item.match && item.match.length > 0 ? item.match : [item.path];
  return targets.some((t) => (item.exact ? path === t : path === t || (t !== '/' && path.startsWith(t + '/'))));
};

/**
 * SlidingNav 집합 컴포넌트
 *
 * 활성 항목 아래의 밑줄 하나가 항목 사이를 미끄러지듯 이동하는 내비게이션(Sliding Underline).
 * 활성 항목의 실제 위치·폭을 측정해 transform/width 로 옮기므로 항목 폭이 달라도 정확하다.
 * 클릭 즉시 밑줄을 먼저 옮기고 화면 이동을 요청해, 다음 화면을 받는 동안에도 반응이 바로 보인다.
 *
 * 기본 컴포넌트 조합: Nav + Button + Span
 *
 * @example
 * {
 *   "type": "composite", "name": "SlidingNav",
 *   "props": {
 *     "currentPath": "{{route.path}}",
 *     "items": [
 *       { "key": "home", "label": "$t:didimdol.nav.home", "path": "/", "exact": true },
 *       { "key": "explore", "label": "$t:didimdol.nav.explore", "path": "/jobfit", "match": ["/jobfit", "/jobs"] }
 *     ]
 *   }
 * }
 */
export const SlidingNav: React.FC<SlidingNavProps> = ({
  items = [],
  currentPath,
  navKey,
  className = '',
  itemClassName = '',
  activeItemClassName = '',
  inactiveItemClassName = '',
  indicatorClassName = '',
  ariaLabel,
  style,
  id,
  editorAttrs,
}) => {
  // 레이아웃의 route.path 는 SPA 이동 뒤에도 처음 주소로 남을 수 있어, 실제 주소 변경을 직접 구독한다.
  // currentPath 는 서버 렌더·편집기 미리보기처럼 window 가 없을 때의 값으로만 쓴다.
  const [locationPath, setLocationPath] = useState<string | null>(() => (typeof window !== 'undefined' ? window.location.pathname : null));
  useEffect(() => onRoutePathChange(setLocationPath), []);
  const path = locationPath ?? currentPath ?? '/';
  const routeKey = useMemo(() => items.find((it) => isActive(it, path))?.key ?? null, [items, path]);
  // 클릭 직후 화면 이동이 끝나기 전까지 낙관적으로 활성 표시
  const [pendingKey, setPendingKey] = useState<string | null>(null);
  const activeKey = pendingKey ?? routeKey;

  const storeKey = navKey ?? ariaLabel ?? 'sliding-nav';
  const itemRefs = useRef<Record<string, HTMLButtonElement | null>>({});
  const [pos, setPos] = useState<Pos | null>(() => lastPositions.get(storeKey) ?? null);
  const [animate, setAnimate] = useState(false);

  // 경로가 실제로 바뀌면 낙관적 표시를 해제
  useLayoutEffect(() => {
    setPendingKey(null);
  }, [routeKey]);

  const measure = useCallback(() => {
    const el = activeKey ? itemRefs.current[activeKey] : null;
    if (!el) {
      setPos(null);
      return;
    }
    const next = { left: el.offsetLeft, width: el.offsetWidth };
    lastPositions.set(storeKey, next);
    setPos(next);
  }, [activeKey, storeKey]);

  useLayoutEffect(() => {
    measure();
    // 첫 측정(직전 위치 복원) 다음 프레임부터 전환 효과를 켠다
    const raf = requestAnimationFrame(() => setAnimate(true));
    return () => cancelAnimationFrame(raf);
  }, [measure]);

  useLayoutEffect(() => {
    if (typeof window === 'undefined') return undefined;
    const onResize = () => measure();
    window.addEventListener('resize', onResize);
    // 웹폰트 로드로 글자 폭이 바뀌는 경우 재측정
    (document as any).fonts?.ready?.then?.(onResize);
    return () => window.removeEventListener('resize', onResize);
  }, [measure]);

  const handleClick = (item: SlidingNavItem) => {
    if (item.key === activeKey) {
      if (path !== item.path) navigate(item.path);
      return;
    }
    setPendingKey(item.key);
    navigate(item.path);
  };

  return (
    <Nav id={id} {...editorAttrs} aria-label={ariaLabel} data-path={path} className={`relative ${className}`} style={style}>
      {items.map((item) => {
        const active = item.key === activeKey;
        return (
          <Button
            key={item.key}
            ref={(el: HTMLButtonElement | null) => {
              itemRefs.current[item.key] = el;
            }}
            type="button"
            aria-current={active ? 'page' : undefined}
            data-testid={item.testId}
            onClick={() => handleClick(item)}
            className={`${itemClassName} ${active ? activeItemClassName : inactiveItemClassName}`}
          >
            {item.label}
          </Button>
        );
      })}
      {pos && (
        <Span
          aria-hidden="true"
          data-testid="sliding-nav-indicator"
          className={`pointer-events-none absolute bottom-0 left-0 ${animate ? 'transition-[transform,width] duration-300 ease-out motion-reduce:transition-none' : ''} ${indicatorClassName}`}
          style={{ width: `${pos.width}px`, transform: `translateX(${pos.left}px)` }}
        />
      )}
    </Nav>
  );
};

export default SlidingNav;
