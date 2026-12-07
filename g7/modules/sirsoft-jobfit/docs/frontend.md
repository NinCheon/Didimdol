# 맞는자리 — 프론트엔드

> 레이아웃·액션 핸들러·전역 진입점·에셋 · 진입점: [AGENTS.md](../AGENTS.md)

## 레이아웃

<!-- @generated:layouts START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
레이아웃 1개 (루트: `resources/layouts`).

| 그룹 | 개수 |
|---|---|
| `admin` | 1개 |

| 레이아웃 | 그룹 | 종류 | extends |
|---|---|---|---|
| `admin_internship_list` | `admin` | 화면 | `_admin_base` |
<!-- @generated:layouts END -->

<!-- @intent START -->
모듈은 사용자 레이아웃을 소유하지 않는다. 자기상태표(포트폴리오·메모)·홈 트렌드 배너·학습 추천 배너·멘토링 미팅룸 화면은 `sirsoft-basic` 템플릿(`layouts/didimdol/profile.json`·`home.json`·`mentoring_detail.json`·`mentoring_room.json`)에 두어 템플릿의 탐색 구조와 다국어 체계를 따른다. 미팅룸 3D 장면·채팅·피아노 선율은 템플릿 `MeetingRoom` 컴포넌트가 맡고, 이 모듈은 참여 판정·일정·메시지·위치 신호 API 만 낸다.
<!-- @intent END -->

## 액션 핸들러

<!-- @generated:handlers START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
_등록하는 액션 핸들러가 없습니다._
<!-- @generated:handlers END -->

<!-- @intent START -->
모듈 전용 브라우저 핸들러는 없다. 템플릿 레이아웃은 엔진의 `apiCall`, `navigate`, `setState` 같은 기본 핸들러로 인증 API를 호출한다.
<!-- @intent END -->

## 전역 진입점

<!-- @generated:frontend-entry START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
_프론트 엔트리포인트가 없습니다._
<!-- @generated:frontend-entry END -->

<!-- @intent START -->
등록할 JavaScript가 없으므로 전역 진입점도 없다. 사용자 상호작용은 레이아웃 JSON과 표준 렌더링 엔진 안에서 끝나며, 모듈이 `window` 전역을 만들지 않는다.
<!-- @intent END -->

## 에셋

<!-- @generated:assets START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
_프론트 에셋이 없습니다._
<!-- @generated:assets END -->

<!-- @intent START -->
모듈은 자체 CSS·JavaScript·외부 CDN 자산을 제공하지 않는다. 화면 스타일은 활성 템플릿이 가진 same-origin 자산과 기본 컴포넌트를 사용한다.
<!-- @intent END -->
