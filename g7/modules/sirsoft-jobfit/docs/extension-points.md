# 맞는자리 — 확장점

> 발행/구독 훅·미들웨어·채널·스케줄 · 진입점: [AGENTS.md](../AGENTS.md)

## 발행 훅

<!-- @generated:hooks-published START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
_이 확장은 훅을 발행하지 않습니다._
<!-- @generated:hooks-published END -->

<!-- @intent START -->
현재 추천 계산은 사용자 상태표와 파일럿 카탈로그만 사용하므로, 다른 확장이 추천 결과를 변경할 훅을 열지 않는다. 외부 데이터가 필요해질 때만 입력·출력 계약을 정의한 뒤 발행 훅을 추가한다.
<!-- @intent END -->

## 구독 훅

<!-- @generated:hooks-subscribed START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 훅 이름 | 유형 | 리스너 | 메서드 | 우선순위 |
|---|---|---|---|---|
| `core.auth.after_register` | action (미선언) | `MemberTypeListener` | `applyMemberType` | 20 |
| `core.auth.register_validation_rules` | filter | `MemberTypeListener` | `addRegisterRule` | 20 |
| `core.user.before_delete` | action (미선언) | `MentoringCleanupListener` | `purge` | 20 |
| `core.user.before_delete` | action (미선언) | `PortfolioCleanupListener` | `purge` | 20 |
| `core.user.before_withdraw` | action (미선언) | `MentoringCleanupListener` | `purge` | 20 |
| `core.user.before_withdraw` | action (미선언) | `PortfolioCleanupListener` | `purge` | 20 |
| `core.user.filter_resource_data` | filter | `MemberTypeListener` | `injectMemberType` | 30 |
<!-- @generated:hooks-subscribed END -->

<!-- @intent START -->
MVP는 독립적으로 동작하며 다른 도메인의 이벤트를 소비하지 않는다. 사용자 상태표의 자동 갱신이 필요해지면 먼저 개인정보 동의와 갱신 근거를 설계한다.
<!-- @intent END -->

## 훅 리스너

<!-- @generated:listeners START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 리스너 | 구독 훅 | 등록 방식 | HookListenerInterface | 파일 |
|---|---|---|---|---|
| `MemberTypeListener` | 3개 | 명시 등록 | ✅ | `src/Listeners/MemberTypeListener.php` |
| `MentoringCleanupListener` | 2개 | 명시 등록 | ✅ | `src/Listeners/MentoringCleanupListener.php` |
| `PortfolioCleanupListener` | 2개 | 명시 등록 | ✅ | `src/Listeners/PortfolioCleanupListener.php` |
<!-- @generated:listeners END -->

<!-- @intent START -->
구독 훅이 없으므로 리스너도 없다. 새 리스너는 Repository 인터페이스를 통해서만 데이터를 변경하고, 부수 작업이 아닌 상태 변경을 비동기 훅에 맡기지 않는다.
<!-- @intent END -->

## 레이아웃 확장

<!-- @generated:layout-extensions START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
_레이아웃 확장이 없습니다._
<!-- @generated:layout-extensions END -->

<!-- @intent START -->
사용자 화면은 `sirsoft-basic` 템플릿이 소유한다. 이 모듈은 API만 제공하므로 코어 레이아웃을 직접 주입하거나 템플릿 화면을 덮어쓰지 않는다.
<!-- @intent END -->

## 미들웨어

<!-- @generated:middleware START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
_등록하는 미들웨어가 없습니다._
<!-- @generated:middleware END -->

<!-- @intent START -->
별도 미들웨어는 없으며 모든 API는 라우트 그룹의 `auth:sanctum`과 throttle을 사용한다. 추가 접근 제어가 필요하면 전역 등록 대신 이 모듈 라우트에만 명시한다.
<!-- @intent END -->

## 브로드캐스트 채널

<!-- @generated:channels START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
_등록하는 브로드캐스트 채널이 없습니다._
<!-- @generated:channels END -->

<!-- @intent START -->
추천 결과는 저장 시점에 계산하지 않고 조회 시점에 만든다. 따라서 실시간 알림이나 브로드캐스트 채널이 필요하지 않다.
<!-- @intent END -->

## 스케줄

<!-- @generated:schedules START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 스케줄 | 주기 | 설명 |
|---|---|---|
| `sirsoft-jobfit:collect-internships` | `daily` | 정부출연연구기관 채용 게시판에서 인턴 공고 수집 |
| `sirsoft-jobfit:analyze-trends` | `daily` | 정부출연연구기관 채용 트렌드 분석 (홈 배너·학습 추천) |
<!-- @generated:schedules END -->

<!-- @intent START -->
외부 공고 동기화나 일괄 재계산이 MVP 범위가 아니므로 스케줄 작업이 없다. 향후 카탈로그 데이터 갱신이 생기면 운영자가 명시적으로 실행하는 경로부터 제공한다.
<!-- @intent END -->

## 알림 정의

<!-- @generated:notifications START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
_등록하는 알림 정의가 없습니다._
<!-- @generated:notifications END -->

<!-- @intent START -->
상태표 저장과 추천 확인은 사용자가 직접 수행하는 화면 흐름이므로 별도 알림을 만들지 않는다. 알림을 추가할 때는 사용자가 수신을 기대하는 변경만 대상으로 한다.
<!-- @intent END -->
