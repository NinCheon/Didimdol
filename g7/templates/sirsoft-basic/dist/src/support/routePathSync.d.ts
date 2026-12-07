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
export declare const ROUTE_PATH_EVENT = "g7:routepath";
/** 한 번만 설치한다. 여러 번 불러도 안전하다. */
export declare function installRoutePathSync(): void;
/** 컴포넌트가 경로 변경을 구독할 때 쓴다. 해제 함수를 돌려준다. */
export declare function onRoutePathChange(listener: (path: string) => void): () => void;
