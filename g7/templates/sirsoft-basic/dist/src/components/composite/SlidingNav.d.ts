import { default as React } from 'react';
import { EditorAttrs } from '../../types';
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
export declare const SlidingNav: React.FC<SlidingNavProps>;
export default SlidingNav;
