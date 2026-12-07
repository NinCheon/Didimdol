import { default as React } from 'react';
import { EditorAttrs } from '../../types';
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
export declare const StoryCarousel: React.FC<StoryCarouselProps>;
export default StoryCarousel;
