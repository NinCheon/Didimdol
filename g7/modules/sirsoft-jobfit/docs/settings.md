# 맞는자리 — 설정·권한·라우트

> 설정 스키마·권한·메뉴·라우트·의존 관계 · 진입점: [AGENTS.md](../AGENTS.md)

## 설정 스키마

<!-- @generated:settings-schema START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
_`getSettingsSchema()` 선언이 없습니다._

기본값 파일: `config/settings/defaults.json`
<!-- @generated:settings-schema END -->

<!-- @intent START -->
파일럿 범위에서는 운영자 설정을 두지 않는다. 지역·직무·태그 카탈로그는 배포되는 서비스 코드가 단일 출처이며, 화면별 설정 사본을 만들지 않는다.
<!-- @intent END -->

## 권한

<!-- @generated:permissions START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 카테고리 | 이름 | 액션 | 라우트 키 |
|---|---|---|---|
| `mentor` | 멘토 | `access` | - |
| `internships` | 정부출연연구기관 인턴 공고 관리 | `read`, `update`, `delete` | `internship` |
<!-- @generated:permissions END -->

<!-- @intent START -->
별도 역할 권한은 없지만 모든 상태표 API는 인증이 필수다. 컨트롤러는 현재 인증 사용자 ID만 사용하므로 다른 사용자의 상태표를 읽거나 수정할 수 없다.
<!-- @intent END -->

## 메뉴

<!-- @generated:menus START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 구분 | slug | 이름 | URL | 하위 |
|---|---|---|---|---|
| 관리자 | `sirsoft-jobfit` | 정부출연연구기관 인턴 공고 | `/admin/internships` | - |
<!-- @generated:menus END -->

<!-- @intent START -->
관리자 메뉴는 제공하지 않는다. 사용자 진입점은 이 모듈이 아닌 `sirsoft-basic` 템플릿의 `/jobfit` 및 `/jobfit/profile` 경로가 소유한다.
<!-- @intent END -->

## 라우트

<!-- @generated:routes START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 종류 | 파일 | URL prefix |
|---|---|---|
| `api` | `src/routes/api.php` | `/api/modules/sirsoft-jobfit/...` |

확장 라우트는 **활성 상태인 확장의 것만** 등록됩니다. 라우트 정의를 바꾸면 라우트 캐시 재생성이 필요합니다.
<!-- @generated:routes END -->

<!-- @intent START -->
프로필 조회·저장과 추천 조회는 모두 현재 로그인 사용자 범위의 API다. 라우트 파일을 바꾸면 모듈 활성 상태 캐시를 무효화한 뒤 `RouteCacheHelper::rebuild()`가 새 라우트 구성을 다시 생성해야 한다.
<!-- @intent END -->

## 의존 관계

<!-- @generated:dependencies START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
**이 확장이 의존하는 확장**

| 확장 | 유형 | 버전 제약 | 번들 |
|---|---|---|---|
| `sirsoft-board` | 모듈 | `>=1.1.0` | ✅ |

**이 확장에 의존하는 확장** (이 확장을 비활성화하면 함께 영향을 받습니다)

| 확장 | 유형 | 요구 버전 |
|---|---|---|
| `pre-basic` | 템플릿 | `>=0.9.0` |
| `sirsoft-basic` | 템플릿 | `>=0.11.0` |
<!-- @generated:dependencies END -->

<!-- @intent START -->
모듈은 코어만으로 상태표와 API를 제공한다. `sirsoft-basic`은 화면에서 이 API를 소비하므로, 공개 응답 필드·태그 어휘·라우트 경로를 변경하면 템플릿 의존성도 함께 갱신한다.
<!-- @intent END -->
