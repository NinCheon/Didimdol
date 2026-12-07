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
  getState(): { x: number; z: number; ry: number; moving: boolean };
  sitDown(): void;
  focus(): void;
  dispose(): void;
}

export interface MeetingEngineApi {
  create(container: HTMLElement, options: Record<string, unknown>): MeetingEngine;
  supported(): boolean;
}

const TEMPLATE_ID = 'sirsoft-basic';
const ENGINE_PATH = 'js/meeting-room-engine.iife.js';
let pending: Promise<MeetingEngineApi> | null = null;

export function engineUrl(): string | null {
  const w = window as any;
  const asset = w.G7Core?.asset;
  if (typeof asset?.template !== 'function') return null;
  return asset.template(TEMPLATE_ID, ENGINE_PATH, w.G7Config?.cache_version ?? null);
}

export function loadEngine(): Promise<MeetingEngineApi> {
  const w = window as any;
  if (w.DidimdolMeetingEngine?.create) return Promise.resolve(w.DidimdolMeetingEngine);
  if (pending) return pending;
  const url = engineUrl();
  if (!url) return Promise.reject(new Error('asset url unavailable'));
  pending = new Promise<MeetingEngineApi>((resolve, reject) => {
    const script = document.createElement('script');
    script.src = url;
    script.async = true;
    script.dataset.didimdolMeetingEngine = '1';
    script.onload = () => (w.DidimdolMeetingEngine?.create ? resolve(w.DidimdolMeetingEngine) : reject(new Error('engine missing')));
    script.onerror = () => {
      script.remove();
      pending = null; // 다시 시도할 수 있게
      reject(new Error('engine load failed'));
    };
    document.head.appendChild(script);
  });
  return pending;
}
