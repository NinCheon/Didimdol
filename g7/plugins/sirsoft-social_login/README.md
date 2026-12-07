# 그누보드7 간편 로그인 플러그인

**그누보드7 플러그인 · sirsoft-social_login**
카카오·구글 계정으로 로그인하고 가입하며, 마이페이지에서 기존 계정에 연결합니다.

<!-- @generated:badges START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
<p align="center">
  <img src="https://img.shields.io/badge/version-0.2.0-0066FF?style=flat-square" alt="version 0.2.0">
  <img src="https://img.shields.io/badge/type-%ED%94%8C%EB%9F%AC%EA%B7%B8%EC%9D%B8-555555?style=flat-square" alt="type 플러그인">
  <img src="https://img.shields.io/badge/%EA%B7%B8%EB%88%84%EB%B3%B4%EB%93%9C7-%3E%3D7.0.0-1F883D?style=flat-square" alt="그누보드7 &gt;=7.0.0">
  <img src="https://img.shields.io/badge/license-MIT-8250DF?style=flat-square" alt="license MIT">
</p>
<!-- @generated:badges END -->

---

[소개](#소개) · [주요 기능](#주요-기능) · [동작 방식](#동작-방식) · [요구 사항](#요구-사항) · [설치](#설치) · [관리자 설정](#관리자-설정) · [사용 방법](#사용-방법) · [다른 확장과의 연동](#다른-확장과의-연동) · [문서](#문서) · [트러블슈팅](#트러블슈팅) · [변경 이력](#변경-이력) · [라이선스](#라이선스)

---

## 소개

<!-- @intent START -->
카카오·구글 계정으로 사이트에 로그인하고 가입하는 플러그인입니다. 처음 로그인하는 사람은 이메일과 약관 동의만 확인하는 간편 가입 화면으로 이어지고, 이미 가입한 회원은 마이페이지에서 카카오·구글 계정을 연결해 그 계정으로도 로그인할 수 있습니다.

의도적으로 하지 않는 것: 이메일이 같다고 기존 계정에 자동으로 합치기, 프로필 사진 가져오기, 2단계 인증 사이트에서 간편 로그인 허용.
<!-- @intent END -->

## 주요 기능

<!-- @intent START -->
| 영역 | 기능 |
|---|---|
| 로그인·가입 화면 | 「카카오 로그인」·「Google 계정으로 계속하기」 버튼 |
| 간편 가입 | 이메일(카카오가 주지 않으면 직접 입력)·이름·약관 동의만 확인 |
| 마이페이지 | 카카오·구글 연결·해제 (간편 가입 회원은 비밀번호를 정하기 전까지 마지막 연결 해제 불가) |
| 관리자 | 제공자별 사용·키 입력(또는 .env)·Redirect URI·준비 상태 |

| 영역 | 설명 |
|---|---|
| - | - |
<!-- @intent END -->

## 동작 방식

<!-- @intent START -->
```mermaid
flowchart LR
    A[로그인 화면 버튼] --> B[/plugins/…/redirect/]
    B --> C[카카오·구글 로그인]
    C --> D[/plugins/…/callback/]
    D -->|연결된 계정| E[/auth/social#ticket/]
    D -->|처음| F[/auth/social#signup — 간편 가입/]
    D -->|이메일이 이미 회원| G[안내: 기존 계정으로 로그인 후 연결]
    E --> H[로그인 완료]
    F --> H
```

```mermaid
flowchart LR
  A[운영자] --> B[화면]
  B --> C[처리]
```
<!-- @intent END -->

## 요구 사항

<!-- @generated:requirements START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 항목 | 값 |
|---|---|
| 그누보드7 코어 | `>=7.0.0` |
| PHP | `^8.2` |
<!-- @generated:requirements END -->

## 설치

<!-- @generated:install START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
```bash
# 번들 설치 (코어에 동봉된 소스에서 설치)
php artisan plugin:install sirsoft-social_login

# 활성화
php artisan plugin:activate sirsoft-social_login

# 업데이트 (번들 소스 기준 강제 반영)
php artisan plugin:update sirsoft-social_login --force
```
<!-- @generated:install END -->

## 관리자 설정

<!-- @generated:settings-summary START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 키 | 의미 | 기본값 |
|---|---|---|
| `kakao_enabled` | 카카오 로그인 사용 | `true` |
| `kakao_client_id` | 카카오 Client ID | - |
| `kakao_client_secret` | 카카오 Client Secret | - |
| `google_enabled` | 구글 로그인 사용 | `true` |
| `google_client_id` | 구글 Client ID | - |
| `google_client_secret` | 구글 Client Secret | - |

개발자용 상세(타입·검증·저장 위치)는 [설정 스키마](docs/settings.md#설정-스키마) 를 보세요.
<!-- @generated:settings-summary END -->

<!-- @intent START -->
Client ID·Secret 을 이 화면에 넣으면 그 값을 쓰고, 비워 두면 서버 .env(`KAKAO_CLIENT_ID`·`KAKAO_CLIENT_SECRET`·`GOOGLE_CLIENT_ID`·`GOOGLE_CLIENT_SECRET`)를 씁니다. 「사용」 을 끄면 로그인·가입 화면에서 버튼이 사라집니다. Redirect URI 칸의 주소를 카카오·구글 콘솔에 글자 그대로 등록해야 합니다.
<!-- @intent END -->

## 사용 방법

<!-- @intent START -->
1. **카카오**: Kakao Developers → 앱 → 플랫폼 키(REST API 키·클라이언트 시크릿 「사용함」) → 카카오 로그인 사용 ON → 리다이렉트 URI 등록 → 동의항목(닉네임 필수).
2. **구글**: Google Cloud Console → OAuth 동의 화면(email·profile·openid) → OAuth 클라이언트 ID(웹 애플리케이션) → 승인된 리디렉션 URI 등록 → 게시 상태를 프로덕션으로.
3. 키를 관리자 설정 또는 서버 .env 에 넣고 준비 상태가 「준비됨」 인지 확인합니다.
<!-- @intent END -->

## 다른 확장과의 연동

<!-- @generated:integrations START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
**이 확장이 의존하는 확장**

없음 — 코어만으로 동작합니다.

**이 확장에 의존하는 확장** (이 확장을 비활성화하면 함께 영향을 받습니다)

없음.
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
| 카카오 화면에 KOE006 | Redirect URI 불일치 | 관리자 설정의 Redirect URI 를 콘솔에 그대로 등록 |
| 카카오 화면에 KOE205 | 동의항목 미설정 | 카카오 로그인 → 동의항목에서 닉네임 설정 |
| 구글 `redirect_uri_mismatch` | 승인된 리디렉션 URI 불일치 | 콘솔에 Redirect URI 그대로 등록 |
| 결과 화면 「요청이 만료」 | 10분 넘게 로그인 화면에 머묾·다른 브라우저에서 이어감 | 처음부터 다시 |
| 「2단계 인증을 사용합니다」 | 사이트 2단계 인증이 켜져 있음 | 이메일·비밀번호로 로그인 (의도된 차단) |
| 버튼이 보이지 않음 | 「사용」 꺼짐 또는 플러그인 비활성 | 관리자 설정·플러그인 목록 확인 |

| 증상 | 원인 | 조치 |
|---|---|---|
| - | - | - |
<!-- @intent END -->

## 변경 이력

[CHANGELOG.md](CHANGELOG.md)

## 라이선스

MIT
