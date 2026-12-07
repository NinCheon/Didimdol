# 간편 로그인 — 데이터 모델

> 모델·소유 테이블·마이그레이션·Enum · 진입점: [AGENTS.md](../AGENTS.md)

## 모델

<!-- @generated:models START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 모델 | 테이블 | fillable | 관계 | 특성 |
|---|---|---|---|---|
| `SocialAccount` | `social_login_accounts` | 7 | user→User | - |
| `SocialMember` | `social_login_members` | 3 | - | - |
<!-- @generated:models END -->

<!-- @intent START -->
`SocialAccount` 는 회원 ↔ 제공자 계정 연결 한 건, `SocialMember` 는 간편 가입 회원의 「비밀번호를 정했는가」 기록이다. 간편 가입은 임의 비밀번호로 시작하므로, 이 기록이 없으면 마지막 연결 해제로 로그인 수단이 사라지는 것을 막을 수 없다.
<!-- @intent END -->

## 소유 테이블

<!-- @generated:tables START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 테이블 | 모델 |
|---|---|
| `social_login_accounts` | `SocialAccount` |
| `social_login_members` | `SocialMember` |
<!-- @generated:tables END -->

<!-- @intent START -->
`social_login_accounts` 는 (provider, provider_user_id) 와 (user_id, provider) 가 각각 유일하다 — 한 간편 계정은 한 회원에만, 한 회원은 제공자당 한 계정만. 제공자 이메일·이름은 참고용이며 로그인 판정에 쓰지 않는다.
<!-- @intent END -->

## 마이그레이션

<!-- @generated:migrations START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
마이그레이션 1개.

| 파일 | 생성 테이블 | 변경 테이블 | down() |
|---|---|---|---|
| `2026_11_08_000001_create_social_login_tables.php` | `social_login_accounts`, `social_login_members` | `social_login_accounts`, `social_login_members` | ✅ |
<!-- @generated:migrations END -->

<!-- @intent START -->
회원 FK 는 CASCADE 를 걸지 않는다. 삭제·탈퇴 때 `UserLifecycleListener` 가 명시적으로 지운다 (CASCADE 의존 금지 규정).
<!-- @intent END -->

## Enum

<!-- @generated:enums START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| Enum | backing | case 수 | case |
|---|---|---|---|
| `SocialProvider` | `string` | 2 | `kakao`, `google` |
<!-- @generated:enums END -->

<!-- @intent START -->
`SocialProvider` 가 제공자별 인가·토큰·사용자 정보 주소를 한 곳에 둔다. 제공자를 추가하면 여기와 `OAuthClient::toProfile()`, 라우트 whereIn, 버튼 조각을 함께 고친다.
<!-- @intent END -->

## Repository

<!-- @generated:repositories START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 클래스 | 종류 | 설명 |
|---|---|---|
| `SocialAccountRepository` | 구현 | - |
| `SocialAccountRepositoryInterface` | 인터페이스 | - |
| `SocialMemberRepository` | 구현 | - |
| `SocialMemberRepositoryInterface` | 인터페이스 | - |
<!-- @generated:repositories END -->

<!-- @intent START -->
목록은 회원당 제공자 수(2)로 상한이 정해져 있어 페이지네이션하지 않는다. 연결 삭제는 회원 단위(`deleteForUser`)로만 일괄 수행한다.
<!-- @intent END -->
