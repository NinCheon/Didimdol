# 간편 로그인 — 설정·권한·라우트

> 설정 스키마·권한·메뉴·라우트·의존 관계 · 진입점: [AGENTS.md](../AGENTS.md)

## 설정 스키마

<!-- @generated:settings-schema START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 키 | 타입 | 기본값 | 설명 |
|---|---|---|---|
| `kakao_enabled` | `boolean` | `true` | 카카오 로그인 사용 |
| `kakao_client_id` | `string` | - | 카카오 Client ID |
| `kakao_client_secret` | `string` | - | 카카오 Client Secret |
| `google_enabled` | `boolean` | `true` | 구글 로그인 사용 |
| `google_client_id` | `string` | - | 구글 Client ID |
| `google_client_secret` | `string` | - | 구글 Client Secret |

기본값 파일: `config/settings/defaults.json` · 설정 화면 레이아웃: `resources/layouts/admin/plugin_settings.json`
<!-- @generated:settings-schema END -->

<!-- @intent START -->
Client Secret 은 sensitive 로 암호화 저장되고 프론트에 노출되지 않는다(`frontend_schema`). 프론트에는 `kakao_enabled`·`google_enabled` 만 나가며 버튼 표시 여부에 쓰인다. 키가 비어 있으면 서버 .env 를 읽는다(`SocialCredentials`).
<!-- @intent END -->

## 권한

<!-- @generated:permissions START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
_선언된 권한이 없습니다._
<!-- @generated:permissions END -->

<!-- @intent START -->
자체 권한은 없다. 관리자 상태 API 는 코어 `core.plugins.update` 권한을 요구한다.
<!-- @intent END -->

## 메뉴

<!-- @generated:menus START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
_등록하는 메뉴가 없습니다._
<!-- @generated:menus END -->

<!-- @intent START -->
관리자 메뉴는 없다. 설정은 관리자 > 플러그인 목록의 설정 화면에서 연다.
<!-- @intent END -->

## 라우트

<!-- @generated:routes START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 종류 | 파일 | URL prefix |
|---|---|---|
| `api` | `src/routes/api.php` | `/api/plugins/sirsoft-social_login/...` |
| `web` | `src/routes/web.php` | `/plugins/sirsoft-social_login/...` |

확장 라우트는 **활성 상태인 확장의 것만** 등록됩니다. 라우트 정의를 바꾸면 라우트 캐시 재생성이 필요합니다.
<!-- @generated:routes END -->

<!-- @intent START -->
웹 라우트 2개(redirect·callback)는 브라우저가 페이지 전체로 오가는 주소이고, API 는 결과 화면·마이페이지·관리자 화면이 부른다. callback 주소는 제공자 콘솔에 등록된 값이라 바꾸면 콘솔도 바꿔야 한다.
<!-- @intent END -->

## 의존 관계

<!-- @generated:dependencies START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
**이 확장이 의존하는 확장**

없음 — 코어만으로 동작합니다.

**이 확장에 의존하는 확장** (이 확장을 비활성화하면 함께 영향을 받습니다)

없음.
<!-- @generated:dependencies END -->

<!-- @intent START -->
다른 확장에 의존하지 않는다. 결과 화면과 버튼 자리는 sirsoft-basic 템플릿(1.2.0+)이 제공하며, 약관 내용은 sirsoft-page 모듈의 terms·privacy 페이지를 쓴다.
<!-- @intent END -->
