# 그누보드7 간편 로그인 플러그인 — 에이전트 가이드

> 이 문서는 이 플러그인을 수정하는 에이전트·확장개발자를 위한 것입니다. 도입 검토·운영 관점은 [README.md](README.md) 를 보세요.

## TL;DR (5초 요약)

```text
1. 유형: 플러그인 (sirsoft-social_login) — 카카오·구글 간편 로그인·가입과 회원 ↔ 간편 계정 연결을 소유
2. 확장 방식: 버튼은 layout_extensions 로 템플릿 자리(login_social_area·register_social_area·mypage_tab_content)에 끼운다. 결과 화면 /auth/social 은 템플릿 소유
3. 건드리면 안 되는 것: 세션 발급 문(잠금·상태·2단계·after_login) 생략, 이메일 같다고 자동 연결, 결과 값을 query 로 전달, env() 로 키 읽기
4. 작업 위치: `plugins/_bundled/sirsoft-social_login` — 활성 디렉토리 직접 수정 금지
5. 반영: `php artisan plugin:update sirsoft-social_login --force`
```

## 1. 이 확장은 무엇인가

<!-- @intent START -->
카카오·구글 계정으로 로그인·가입하고, 로그인한 회원이 마이페이지에서 간편 계정을 연결·해제하게 한다.

설계 원칙:
- **코어와 같은 문을 지난다.** 가입은 코어 `AuthService::register()` 를 그대로 호출해 약관 동의 기록·기본 역할·가입 정책·가입 훅이 일반 가입과 같다. 로그인 토큰은 코어 발급이 비공개라 `SocialSessionIssuer` 가 발급하되, 잠금 → 계정 상태 → 2단계 인증 → 토큰 수명 → `core.auth.after_login` 순서를 코어와 같게 지난다. 2단계 인증 사이트에서는 간편 로그인을 막는다(우회로가 되므로).
- **자동으로 합치지 않는다.** 제공자가 확인해 준 이메일이 기존 회원과 같아도 연결하지 않고 `email_exists` 로 안내한다. 연결은 로그인한 본인이 마이페이지에서 시작할 때만 일어난다.
- **확인된 이메일만 믿는다.** 카카오 `is_email_verified && is_email_valid`, 구글 `email_verified` 일 때만 이메일을 쓴다. 없으면 가입 때 입력받는다.
- **결과는 # 로 넘긴다.** 콜백은 /auth/social#… 로 보낸다. # 뒤는 서버 기록·Referer 에 남지 않고, 템플릿 핸들러가 읽자마자 지운다. 확인값은 일회용(로그인 2분·가입 30분)이다.
- **로그인 CSRF 를 막는다.** state 를 캐시와 HttpOnly 쿠키(이 플러그인 경로·SameSite=Lax)에 함께 두고 콜백에서 대조한다.

의도적으로 하지 않는 것: 공고·프로필 사진 저장, 제공자 액세스 토큰 보관(사용자 정보를 한 번 읽고 버린다), 비밀번호 없는 계정의 마지막 연결 해제.
<!-- @intent END -->

## 2. 디렉토리 지도

<!-- @generated:directory-map START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 경로 | 역할 | 수정 시 필요한 절차 |
|---|---|---|
| `plugin.json` | manifest (버전 SSoT) | version 변경 시 package.json·package-lock.json·composer.json 동기화 |
| `plugin.php` | 진입 클래스 (선언형 표면 SSoT) | 표면 변경 시 `ext:docgen` 재실행 + 코어 최소 버전 검토 |
| `src/Http/Controllers/` | 컨트롤러 | API 표면 변경 시 `api:docgen` 재실행 |
| `src/Http/Requests/` | FormRequest (검증 SSoT) | 검증 규칙은 Service 가 아니라 여기에 둔다 |
| `src/Services/` | 비즈니스 로직 | Repository 인터페이스 주입 (구체 클래스 금지) |
| `src/Repositories/` | 데이터 접근 | 목록 쿼리는 컬럼 프루닝·정렬 화이트리스트 확인 |
| `src/Models/` | Eloquent 모델 | 스키마 변경 시 마이그레이션 + 업그레이드 스텝 동반 |
| `src/Listeners/` | 훅 리스너 | Repository 경유 (Model·DB 파사드 직접 접근 금지) |
| `src/Enums/` | 상태·타입·분류 | 문자열 리터럴 대신 Enum 을 SSoT 로 둔다 |
| `src/routes/` | 라우트 | 모든 라우트에 `name()` 필수 |
| `database/migrations/` | 마이그레이션 | 한국어 comment + `down()` 필수, 기설치본은 업그레이드 스텝으로 백필 |
| `resources/layouts/` | 레이아웃 JSON | `php artisan plugin:update sirsoft-social_login --force` (빌드 불필요) |
| `resources/extensions/` | 다른 확장 레이아웃에 주입하는 조각 | `php artisan plugin:update sirsoft-social_login --force` |
| `dist/` | 커밋되는 빌드 산출물 | `--production` 으로 재빌드 (sourceMappingURL 잔존 금지) |
| `config/` | 확장 config | 설정 기본값은 settings 스키마와 어긋나지 않게 |
| `tests/` | 테스트 | 변경 범위만 필터 실행 |
| `CHANGELOG.md` | 변경 이력 | 버전 상향 시 항목 추가 (미기재 시 버전 상향 불가) |
| `docs/` | 개발자 문서 | 표면 변경 시 `php artisan ext:docgen` 재실행 |
| `lang/` | 다국어 | 키 추가 시 ko·en 동시 반영 + 번들 ja 팩 동기화 |
<!-- @generated:directory-map END -->

## 3. 핵심 흐름

<!-- @intent START -->
**로그인**: 버튼(openWindow _self) → `SocialRedirectController@redirect` → `SocialLoginService::redirect()` 가 state 발급 + 쿠키 → 제공자 로그인 → `@callback` → `callback()` 가 state·쿠키 대조 → `OAuthClient::fetchProfile()` → 연결 있음(`SocialAccountRepository::findByProviderUid`)이면 `SocialSessionIssuer::assertCanLogin()` 후 로그인 확인값 → /auth/social#ticket= → 템플릿 `establishSocialSession` 이 `POST /session` → `exchange()` → `issue()` 로 토큰.

**가입**: 연결 없음 + 확인된 이메일이 회원 아님 → 가입 확인값 → /auth/social#signup= → `POST /signup/preview` 로 양식 채움 → `POST /signup`(`SocialSignupRequest`, 코어 가입 규칙 필터 포함) → `signup()` → `AuthService::register()` → 연결 + `social_login_members` 기록.

**연결**: 마이페이지 `POST /accounts/{provider}/link`(auth) → 연결 시작값 → `/redirect?link=` → 콜백에서 그 회원에 연결(다른 회원에 이미 연결된 계정이면 `already_linked`).
<!-- @intent END -->

## 4. 확장점

<!-- @generated:extension-points-summary START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 확장점 | 수 | 상세 |
|---|---|---|
| 발행 훅 | 2개 | [발행 훅](docs/extension-points.md#발행-훅) |
| 구독 훅 | 3개 | [구독 훅](docs/extension-points.md#구독-훅) |
| 훅 리스너 | 1개 | [훅 리스너](docs/extension-points.md#훅-리스너) |
| 레이아웃 확장 | 4개 | [레이아웃 확장](docs/extension-points.md#레이아웃-확장) |
| 미들웨어 | 0개 | [미들웨어](docs/extension-points.md#미들웨어) |
| 브로드캐스트 채널 | 0개 | [브로드캐스트 채널](docs/extension-points.md#브로드캐스트-채널) |
| 스케줄 | 0개 | [스케줄](docs/extension-points.md#스케줄) |
| 알림 정의 | 0개 | [알림 정의](docs/extension-points.md#알림-정의) |
<!-- @generated:extension-points-summary END -->

<!-- @intent START -->
발행 훅은 없다. 코어 훅을 구독해 회원 수명주기를 따른다: `core.user.before_delete`·`core.user.after_withdraw`(연결 삭제, sync — 사용자 행 삭제 전에 지워야 FK 가 막지 않는다), `core.auth.after_password_changed`(간편 가입 회원이 비밀번호를 정했다고 기록). 로그인 완료 시 코어 `core.auth.after_login` 을 발행하므로(context `via: social:{provider}`), 로그인 후처리를 잡으려면 그 훅을 구독한다. 버튼 위치를 바꾸려면 템플릿의 자리 id 를 옮긴다.
<!-- @intent END -->

## 5. 수정 시 동반 의무

- [ ] `_bundled` 에서만 수정하고 `php artisan plugin:update sirsoft-social_login --force` 로 반영
- [ ] manifest version 상향 시 `package.json` · `package-lock.json` · `composer.json` 동기화 + CHANGELOG 기재
- [ ] 스키마 변경 시 마이그레이션(한국어 comment + `down()`) + 기설치본 백필용 업그레이드 스텝
- [ ] 발행 훅 추가·이름 변경 시 `php artisan ext:docgen` 재실행 (구독하는 확장의 계약이 바뀝니다)
- [ ] API 표면 변경 시 `php artisan api:docgen --scope=plugin:sirsoft-social_login` 재실행 + `docs/api/**` 갱신
- [ ] 레이아웃 JSON 변경 시 빌드 없이 update 만 — 신규 Tailwind 클래스는 빌드된 CSS 에 존재하는지 확인
- [ ] 다국어 키 추가 시 ko·en 동시 반영 + 번들 ja 언어팩 증분 동기화
- [ ] 코어 로그인 문(`AuthService::login`·`issueLoginSession`: 잠금·상태·2단계·토큰 수명·after_login)이 바뀌면 `SocialSessionIssuer` 도 같게 맞춘다 — 어긋나면 간편 로그인이 그 통제의 우회로가 된다
- [ ] 제공자 콜백 주소(`src/routes/web.php`)를 바꾸면 카카오·구글 콘솔의 Redirect URI 와 서버 .env(`*_REDIRECT_URI`)도 바꾼다
- [ ] 템플릿 자리 id(login_social_area·register_social_area·mypage_tab_content)를 바꾸면 `resources/extensions/*.json` 의 target_id 도 바꾼다 (템플릿 테스트 didimdol-social-login 이 잠근다)
- [ ] 버튼에 새 Tailwind 클래스를 쓰면 템플릿 `src/styles/safelist.txt` 에 추가하고 템플릿을 다시 빌드한다 (플러그인 조각은 템플릿 빌드가 스캔하지 않는다)

## 6. 금지 패턴

<!-- @intent START -->
| 금지 | 올바른 사용 | 이유 |
|---|---|---|
| 확인된 이메일이 같다고 기존 회원에 자동 연결 | `email_exists` 로 안내, 연결은 로그인한 본인이 마이페이지에서 | 남의 이메일로 만든 간편 계정이 기존 계정을 가로챈다 |
| 로그인·가입 확인값을 query 로 전달 | `/auth/social#…` (fragment) | query 는 서버 접속 기록·Referer 에 남는다 |
| `env('KAKAO_CLIENT_ID')` 로 키 읽기 | `SocialCredentials` (설정 → .env 파일 직접 해석) | 설정 캐시가 있으면 env() 는 null — 키가 있어도 「사용 불가」 가 된다 |
| 세션을 발급하며 잠금·상태·2단계 검사 생략 | `SocialSessionIssuer::issue()` 경유 | 간편 로그인이 계정 잠금·2단계 인증의 우회로가 된다 |
| state 를 캐시에만 두고 쿠키 대조 생략 | 캐시 + HttpOnly 쿠키 대조 | 남이 시작한 로그인을 피해자 브라우저가 이어받는다 (로그인 CSRF) |
| 카카오 인가 요청에 scope 지정 | scope 없이 콘솔 동의항목을 따른다 | 설정하지 않은 범위를 보내면 KOE205 로 로그인이 막힌다 |

| 금지 | 올바른 사용 | 이유 |
|---|---|---|
| - | - | - |
<!-- @intent END -->

## 7. 테스트 실행

<!-- @generated:test-commands START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 종류 | 개수 | 위치 |
|---|---|---|
| PHPUnit | 5개 | `plugins/_bundled/sirsoft-social_login/tests` |
| Vitest | 0개 | — |
| Playwright | 0개 | — |
| 시나리오 매니페스트 | 0개 | — |

기저 TestCase: `tests/PluginTestCase.php` — 확장 테스트는 이 클래스를 상속합니다 (`Tests\TestCase` 직접 상속 금지).

```bash
# PHPUnit (변경 범위만) (Bash)
php vendor/bin/phpunit plugins/_bundled/sirsoft-social_login/tests --filter='<대상클래스>'

```

무필터 전체 실행은 금지되어 있습니다 — 변경 범위에 걸리는 대상만 지정해 실행합니다.
<!-- @generated:test-commands END -->

## 8. 문서 목차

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
