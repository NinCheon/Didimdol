# 간편 로그인 — 확장점

> 발행/구독 훅·미들웨어·채널·스케줄 · 진입점: [AGENTS.md](../AGENTS.md)

## 발행 훅

<!-- @generated:hooks-published START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
발행 훅 2종 / 호출 지점 2곳. 이 중 2종은 `getHooks()` 선언에 없어 소스에서 자동 감지한 것입니다 — 선언에 추가하면 유형과 설명이 함께 실립니다.

| 훅 이름 | 유형 | 설명 | 발행 위치 |
|---|---|---|---|
| `core.auth.after_login` | action | — | `src/Services/SocialSessionIssuer.php:62` |
| `core.auth.register_validation_rules` | filter | — | `src/Http/Requests/SocialSignupRequest.php:44` |
<!-- @generated:hooks-published END -->

<!-- @intent START -->
발행 훅은 없다. 로그인 완료는 코어 `core.auth.after_login` 으로 알린다(context `via: social:{provider}`).
<!-- @intent END -->

## 구독 훅

<!-- @generated:hooks-subscribed START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 훅 이름 | 유형 | 리스너 | 메서드 | 우선순위 |
|---|---|---|---|---|
| `core.auth.after_password_changed` | action (미선언) | `UserLifecycleListener` | `markPasswordSet` | 10 |
| `core.user.after_withdraw` | action (미선언) | `UserLifecycleListener` | `removeLinks` | 10 |
| `core.user.before_delete` | action (미선언) | `UserLifecycleListener` | `removeLinks` | 10 |
<!-- @generated:hooks-subscribed END -->

<!-- @intent START -->
회원 수명주기 훅만 구독한다. 삭제·탈퇴 정리는 sync 로 둔다 — 큐로 미루면 사용자 행 삭제가 FK 에 막힌다.
<!-- @intent END -->

## 훅 리스너

<!-- @generated:listeners START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 리스너 | 구독 훅 | 등록 방식 | HookListenerInterface | 파일 |
|---|---|---|---|---|
| `UserLifecycleListener` | 3개 | 명시 등록 | ✅ | `src/Listeners/UserLifecycleListener.php` |
<!-- @generated:listeners END -->

<!-- @intent START -->
`UserLifecycleListener` 하나가 연결 정리와 비밀번호 설정 기록을 맡는다.
<!-- @intent END -->

## 레이아웃 확장

<!-- @generated:layout-extensions START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 대상 | 설명 |
|---|---|
| `resources/extensions/social-login-buttons.json` | 다른 확장/템플릿 레이아웃에 주입되는 조각 |
| `resources/extensions/social-mypage-accounts.json` | 다른 확장/템플릿 레이아웃에 주입되는 조각 |
| `resources/extensions/social-register-buttons.json` | 다른 확장/템플릿 레이아웃에 주입되는 조각 |
| `resources/extensions/social-settings-accounts.json` | 다른 확장/템플릿 레이아웃에 주입되는 조각 |
<!-- @generated:layout-extensions END -->

<!-- @intent START -->
세 조각이 템플릿 자리에 끼워진다: 로그인(`login_social_area`), 회원가입(`register_social_area`), 마이페이지 프로필(`mypage_tab_content` 끝). 자리 id 가 사라지면 오류 없이 버튼만 사라지므로 템플릿 테스트가 잠근다.
<!-- @intent END -->

## 미들웨어

<!-- @generated:middleware START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
_등록하는 미들웨어가 없습니다._
<!-- @generated:middleware END -->

<!-- @intent START -->
미들웨어를 등록하지 않는다. 라우트별로 throttle 과 auth:sanctum·permission 을 건다.
<!-- @intent END -->

## 브로드캐스트 채널

<!-- @generated:channels START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
_등록하는 브로드캐스트 채널이 없습니다._
<!-- @generated:channels END -->

<!-- @intent START -->
없음.
<!-- @intent END -->

## 스케줄

<!-- @generated:schedules START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
_등록하는 스케줄이 없습니다._
<!-- @generated:schedules END -->

<!-- @intent START -->
없음. 일회용 값은 캐시 TTL 로 사라진다.
<!-- @intent END -->

## 알림 정의

<!-- @generated:notifications START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
_등록하는 알림 정의가 없습니다._
<!-- @generated:notifications END -->

<!-- @intent START -->
없음. 가입 알림은 코어 가입 훅이 보낸다.
<!-- @intent END -->
