# 그누보드7 맞는자리 모듈

**그누보드7 모듈 · sirsoft-jobfit**
대구·경북 취준생을 위한 직무 적합도 분석과 지역 멘토링 모듈

<!-- @generated:badges START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
<p align="center">
  <img src="https://img.shields.io/badge/version-0.11.0-0066FF?style=flat-square" alt="version 0.11.0">
  <img src="https://img.shields.io/badge/type-%EB%AA%A8%EB%93%88-555555?style=flat-square" alt="type 모듈">
  <img src="https://img.shields.io/badge/%EA%B7%B8%EB%88%84%EB%B3%B4%EB%93%9C7-%3E%3D7.0.0-1F883D?style=flat-square" alt="그누보드7 &gt;=7.0.0">
  <img src="https://img.shields.io/badge/license-MIT-8250DF?style=flat-square" alt="license MIT">
  <img src="https://img.shields.io/badge/requires-sirsoft--board-BF8700?style=flat-square" alt="requires sirsoft-board">
</p>
<!-- @generated:badges END -->

---

[소개](#소개) · [주요 기능](#주요-기능) · [동작 방식](#동작-방식) · [요구 사항](#요구-사항) · [설치](#설치) · [관리자 설정](#관리자-설정) · [사용 방법](#사용-방법) · [다른 확장과의 연동](#다른-확장과의-연동) · [문서](#문서) · [트러블슈팅](#트러블슈팅) · [변경 이력](#변경-이력) · [라이선스](#라이선스)

---

## 소개

<!-- @intent START -->
맞는자리는 대구·경북 취준생이 현재 준비한 요건과 선호하는 일하는 방식을 바탕으로 직무를 탐색하도록 돕는다. 화면은 `요건 충족`과 `나와 맞음`을 구분하고, 각 직무에서 이미 가진 근거와 다음 준비 항목을 함께 보여 준다.

이 모듈은 합격 확률, 심리 진단, 특정 기업의 채용 전망을 제공하지 않는다. 현재 버전의 직무 카드와 업무 관찰은 파일럿용 정적 카탈로그다.
<!-- @intent END -->

## 주요 기능

<!-- @intent START -->
| 영역 | 설명 |
|---|---|
| 상태표 | 지역, 관심 직무, 준비 요건, 선호·주의 작업 특성, 경험 메모를 사용자별로 저장 |
| 두 축 추천 | 직무별 요건 상태와 작업 방식의 겹침·주의점을 분리해 3개 직무 카드로 안내 |
| 다음 준비 | 비어 있는 직무 요건을 다음 준비 항목으로 보여 주어 탐색 결과를 행동으로 연결 |
<!-- @intent END -->

## 동작 방식

<!-- @intent START -->
```mermaid
flowchart LR
  A[사용자 상태표] --> B[프로필 API]
  B --> C[요건 및 작업 방식 비교]
  C --> D[두 축 직무 카드]
  D --> E[다음 준비 항목]
```
<!-- @intent END -->

## 요구 사항

<!-- @generated:requirements START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 항목 | 값 |
|---|---|
| 그누보드7 코어 | `>=7.0.0` |
| PHP | `^8.2` |
| 의존 모듈 | `sirsoft-board` `>=1.1.0` |
<!-- @generated:requirements END -->

## 설치

<!-- @generated:install START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
```bash
# 번들 설치 (코어에 동봉된 소스에서 설치)
php artisan module:install sirsoft-jobfit

# 활성화
php artisan module:activate sirsoft-jobfit

# 업데이트 (번들 소스 기준 강제 반영)
php artisan module:update sirsoft-jobfit --force
```
<!-- @generated:install END -->

## 관리자 설정

<!-- @generated:settings-summary START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
_별도의 관리자 설정 항목이 없습니다._
<!-- @generated:settings-summary END -->

<!-- @intent START -->
별도의 관리자 설정은 없다. 직무 카드·허용 태그를 변경하는 개발 작업은 서비스 카탈로그, 입력 검증, 템플릿 선택지를 같은 배포 단위로 갱신해야 한다.
<!-- @intent END -->

## 사용 방법

<!-- @intent START -->
1. `sirsoft-jobfit` 모듈을 설치·활성화하고 `sirsoft-basic` 템플릿을 최신 버전으로 반영한다.
2. 사용자는 `/jobfit/profile`에서 지역, 준비 요건, 선호·주의 작업 특성, 경험 메모를 저장한다.
3. 사용자는 `/jobfit`에서 직무마다 현재 요건 상태, 작업 방식 근거, 다음 준비 항목을 확인한다.
<!-- @intent END -->

## 다른 확장과의 연동

<!-- @generated:integrations START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
**이 확장이 의존하는 확장**

| 확장 | 유형 | 버전 제약 | 번들 |
|---|---|---|---|
| `sirsoft-board` | 모듈 | `>=1.1.0` | ✅ |

**이 확장에 의존하는 확장** (이 확장을 비활성화하면 함께 영향을 받습니다)

| 확장 | 유형 | 요구 버전 |
|---|---|---|
| `pre-basic` | 템플릿 | `>=0.9.0` |
| `sirsoft-basic` | 템플릿 | `>=0.11.0` |
<!-- @generated:integrations END -->

## 문서

<!-- @generated:docs-index START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 문서 | 내용 | 상태 |
|---|---|---|
| [docs/README.md](docs/README.md) | 문서 통합 목차와 실측 집계 | ✅ |
| [docs/architecture.md](docs/architecture.md) | 설계 의도·계층 지도·디렉토리 맵 | ✅ |
| [docs/extension-points.md](docs/extension-points.md) | 발행/구독 훅·미들웨어·채널·스케줄 | ✅ |
| [docs/data-model.md](docs/data-model.md) | 모델·소유 테이블·마이그레이션·Enum | ✅ |
| [docs/settings.md](docs/settings.md) | 설정 스키마·권한·메뉴·라우트·의존 관계 | ✅ |
| [docs/frontend.md](docs/frontend.md) | 레이아웃·액션 핸들러·전역 진입점·에셋 | ✅ |
| [docs/editor-spec.md](docs/editor-spec.md) | 레이아웃 편집기에 선언한 팔레트·컨트롤·샘플 데이터 | ✅ |
| [docs/api/](docs/api/README.md) | API 레퍼런스 (엔드포인트별 파라미터·응답 필드) | ✅ |
| [CHANGELOG.md](CHANGELOG.md) | 변경 이력 | ✅ |
<!-- @generated:docs-index END -->

## 트러블슈팅

<!-- @intent START -->
| 증상 | 원인 | 조치 |
|---|---|---|
| 맞는자리 화면이 열리지 않음 | 모듈 또는 템플릿이 최신 설치본으로 반영되지 않음 | `module:update sirsoft-jobfit --force`와 템플릿 업데이트를 실행 |
| API가 404를 반환 | 모듈 상태 또는 라우트 캐시가 이전 상태임 | 모듈을 활성화하고 모듈 캐시와 라우트 캐시를 갱신 |
| 추천 근거가 비어 보임 | 상태표에 준비 요건이나 작업 특성이 아직 입력되지 않음 | 프로필 화면에서 해당 항목을 선택해 저장 |
<!-- @intent END -->

## 변경 이력

[CHANGELOG.md](CHANGELOG.md)

## 라이선스

MIT
