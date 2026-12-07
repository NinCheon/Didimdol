/**
 * 미팅룸 3D 엔진 번들(dist/js/meeting-room-engine.iife.js)을 한 번만 불러온다
 *
 * 메인 번들과 따로 있는 파일이라 미팅룸 화면에서만 받는다. 주소는 코어 자산 URL 규칙(G7Core.asset.template)으로
 * 만들고, 확장 캐시 버전을 붙여 템플릿을 업데이트하면 새 파일을 받게 한다.
 */
export interface MeetingPeer {
    name: string;
    role: 'mentee' | 'mentor';
    x: number;
    z: number;
    ry: number;
    moving: boolean;
}
export interface MeetingEngine {
    setPeer(peer: MeetingPeer | null): void;
    setSelfName(name: string): void;
    getState(): {
        x: number;
        z: number;
        ry: number;
        moving: boolean;
    };
    sitDown(): void;
    focus(): void;
    dispose(): void;
}
export interface MeetingEngineApi {
    create(container: HTMLElement, options: Record<string, unknown>): MeetingEngine;
    supported(): boolean;
}
export declare function engineUrl(): string | null;
export declare function loadEngine(): Promise<MeetingEngineApi>;
