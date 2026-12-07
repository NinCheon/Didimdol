/**
 * 현재 경로를 전역 상태 `_global.routePath` 로 동기화한다.
 *
 * 레이아웃의 `route.path` 는 SPA 로 화면을 옮겨도 처음 연 주소로 남는다(공통 레이아웃·페이지 슬롯 모두).
 * 그래서 메뉴·하단 탭의 활성 표시처럼 "지금 어느 화면인가" 를 판단하는 곳은 이 값을 쓴다:
 *   "{{_global.routePath ?? route.path}}"
 *
 * history.pushState/replaceState 를 한 번만 감싸 경로 변경 이벤트(`g7:routepath`)를 내보내고,
 * 뒤로·앞으로 가기(popstate)도 같은 경로로 처리한다.
 */

export const ROUTE_PATH_EVENT = 'g7:routepath';

let installed = false;

const currentPath = (): string => (typeof window !== 'undefined' ? window.location.pathname : '/');

const publish = (): void => {
  const path = currentPath();
  const g7 = (window as any).G7Core;
  const state = g7?.state;
  try {
    if (state?.get?.()?.routePath !== path) {
      state?.set?.({ routePath: path });
    }
  } catch {
    // 상태 저장소가 아직 준비되지 않았으면 이벤트만 보낸다 (다음 이동 때 다시 동기화)
  }
  window.dispatchEvent(new CustomEvent(ROUTE_PATH_EVENT, { detail: { path } }));
};

/** 한 번만 설치한다. 여러 번 불러도 안전하다. */
export function installRoutePathSync(): void {
  if (installed || typeof window === 'undefined') return;
  installed = true;

  for (const method of ['pushState', 'replaceState'] as const) {
    const original = window.history[method];
    window.history[method] = function patched(this: History, ...args: Parameters<History['pushState']>) {
      const result = original.apply(this, args);
      publish();
      return result;
    } as History['pushState'];
  }
  window.addEventListener('popstate', publish);
  publish();
}

/** 컴포넌트가 경로 변경을 구독할 때 쓴다. 해제 함수를 돌려준다. */
export function onRoutePathChange(listener: (path: string) => void): () => void {
  if (typeof window === 'undefined') return () => undefined;
  const handler = (e: Event) => listener((e as CustomEvent).detail?.path ?? currentPath());
  window.addEventListener(ROUTE_PATH_EVENT, handler);
  return () => window.removeEventListener(ROUTE_PATH_EVENT, handler);
}
