# 간편 로그인 — 프론트엔드

> 레이아웃·액션 핸들러·전역 진입점·에셋 · 진입점: [AGENTS.md](../AGENTS.md)

## 레이아웃

<!-- @generated:layouts START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
레이아웃 1개 (루트: `resources/layouts`).

| 그룹 | 개수 |
|---|---|
| `admin` | 1개 |

| 레이아웃 | 그룹 | 종류 | extends |
|---|---|---|---|
| `plugin_settings` | `admin` | 화면 | `_admin_base` |
<!-- @generated:layouts END -->

<!-- @intent START -->
관리자 설정 화면(`plugin_settings`)만 소유한다. 사용자 결과 화면 `/auth/social` 은 sirsoft-basic 템플릿 소유다.
<!-- @intent END -->

## 액션 핸들러

<!-- @generated:handlers START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
_등록하는 액션 핸들러가 없습니다._
<!-- @generated:handlers END -->

<!-- @intent START -->
핸들러를 등록하지 않는다. 결과 화면의 세션 확정(`sirsoft-basic.establishSocialSession`)·결과 읽기(`sirsoft-basic.readSocialResult`)는 템플릿 핸들러이며, 세션 확정은 이 플러그인 API 경로만 허용한다.
<!-- @intent END -->

## 전역 진입점

<!-- @generated:frontend-entry START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
_프론트 엔트리포인트가 없습니다._
<!-- @generated:frontend-entry END -->

<!-- @intent START -->
프론트 번들이 없어 전역 진입점도 없다.
<!-- @intent END -->

## 에셋

<!-- @generated:assets START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
_프론트 에셋이 없습니다._
<!-- @generated:assets END -->

<!-- @intent START -->
버튼 로고(`dist/images/kakao.svg`·`google.svg`)를 자체 제공한다 — 외부 CDN 금지 규정. `/api/plugins/assets/sirsoft-social_login?file=dist/images/…` 로 서빙된다.
<!-- @intent END -->
