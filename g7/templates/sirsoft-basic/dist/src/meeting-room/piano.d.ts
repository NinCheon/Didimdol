/**
 * 미팅룸 피아노 선율 — 음원 파일 없이 브라우저에서 만든다 (저작권·외부 요청 없음)
 *
 * 느린 박자(분당 60박 안팎)로 Cmaj7 → Am7 → Fmaj7 → G6sus 를 돌며, 왼손은 마디 첫 박의 낮은 음,
 * 오른손은 화음을 천천히 펼쳐 친다. 가끔 펜타토닉 음 하나를 위에 얹어 같은 마디도 매번 조금씩 다르게 들린다.
 * 소리는 배음 몇 개를 더한 뒤 천천히 사라지게 하고, 만든 잔향(합성 임펄스)을 살짝 섞어 방 안에서 치는 느낌을 낸다.
 *
 * 자동 재생하지 않는다 — 사용자가 「피아노 선율 켜기」를 눌렀을 때만 시작한다(브라우저 정책과 배려).
 */
export interface Piano {
    /** 0~1 */
    setVolume(volume: number): void;
    stop(): void;
}
export declare function midi(name: string): number;
export declare const freq: (n: number) => number;
/** 화음 진행 — [왼손 낮은 음, 오른손 화음 음들] */
export declare const PROGRESSION: Array<[string, string[]]>;
/** 오른손 펼침 순서 (한 마디 8분음표 여덟 칸 — null 은 쉼) */
export declare const PATTERNS: Array<Array<number | null>>;
export declare function startPiano(volume?: number): Piano | null;
