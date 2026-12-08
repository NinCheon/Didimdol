# 맞는자리 — 아키텍처

> 설계 의도와 계층 구조 · 진입점: [AGENTS.md](../AGENTS.md)

## 설계 의도

<!-- @intent START -->
맞는자리는 정부출연연구기관 지원을 준비하는 학부생을 위한 직무 탐색 모듈이다. 추천은 합격 확률이나 심리 진단을 만들지 않고, 공개된 공고와 본인이 올린 객관적 자료(CV·포트폴리오)만 근거로 삼는다. 주관적 자기평가(직무검사·자기상태표)는 쓰지 않는다. 숫자(공고 집계)는 서버가, 문장(트렌드 요약·추천 이유)은 AI 가 쓴다.
<!-- @intent END -->

## 계층 지도

<!-- @intent START -->
`JobfitProfileController`가 인증된 사용자 ID만 받아 `UpsertJobfitProfileRequest`로 입력을 검증하고, `JobfitService`가 Repository 인터페이스로 메모를 저장한다.

트렌드는 `TrendService`(오케스트레이션) → `TrendStatsBuilder`(DB 를 모르는 순수 집계) → `TrendAdvisorInterface`(Claude, 구조화 출력) → `TrendAnalysis::normalize`(개수·길이 자르기) → `JobfitTrendReportRepositoryInterface`. 학습 추천은 `LearningService` 가 포트폴리오·트렌드를 모아 같은 AI 계약의 `recommend()` 를 부르고, `LearningLinks` 가 공급처 검색 주소를 붙인다.

멘토링 미팅룸은 `MentoringService` 가 자리(멘티·멘토·방문자)·멘토 자리 맡기·일정 제안을 판정하고(입장은 시간과 무관하게 참여자면 열린다), `JobfitMentoringRepositoryInterface`(방·제안·메시지)와 `MentoringPostLookupInterface`(게시판 모듈 질문 글)를 쓴다. 위치 신호는 모듈 캐시(`CacheInterface`)에만 둔다. 도메인 사유는 `MentoringException`(사유 코드 + HTTP 상태)로 올라와 컨트롤러가 다국어 키 응답으로 바꾼다.

디딤돌 AI 엔진(`DidimdolEngineClient`)은 공고 원문 읽기에만 쓴다. `X-Didimdol-Key` 를 실어 부르고, 엔진 오류는 `DidimdolEngineException` 사유 코드로 바뀐다.
<!-- @intent END -->

## 디렉토리

<!-- @generated:directory-map START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 경로 | 역할 | 수정 시 필요한 절차 |
|---|---|---|
| `module.json` | manifest (버전 SSoT) | version 변경 시 package.json·package-lock.json·composer.json 동기화 |
| `module.php` | 진입 클래스 (선언형 표면 SSoT) | 표면 변경 시 `ext:docgen` 재실행 + 코어 최소 버전 검토 |
| `src/Http/Controllers/` | 컨트롤러 | API 표면 변경 시 `api:docgen` 재실행 |
| `src/Http/Requests/` | FormRequest (검증 SSoT) | 검증 규칙은 Service 가 아니라 여기에 둔다 |
| `src/Http/Resources/` | API 리소스 | 목록 응답은 화면이 실제로 그리는 것만 싣는다 |
| `src/Services/` | 비즈니스 로직 | Repository 인터페이스 주입 (구체 클래스 금지) |
| `src/Repositories/` | 데이터 접근 | 목록 쿼리는 컬럼 프루닝·정렬 화이트리스트 확인 |
| `src/Models/` | Eloquent 모델 | 스키마 변경 시 마이그레이션 + 업그레이드 스텝 동반 |
| `src/Listeners/` | 훅 리스너 | Repository 경유 (Model·DB 파사드 직접 접근 금지) |
| `src/Enums/` | 상태·타입·분류 | 문자열 리터럴 대신 Enum 을 SSoT 로 둔다 |
| `src/routes/` | 라우트 | 모든 라우트에 `name()` 필수 |
| `src/lang/` | 백엔드 다국어 | ko·en 동시 반영 + 번들 ja 팩 동기화 |
| `database/migrations/` | 마이그레이션 | 한국어 comment + `down()` 필수, 기설치본은 업그레이드 스텝으로 백필 |
| `resources/layouts/` | 레이아웃 JSON | `php artisan module:update sirsoft-jobfit --force` (빌드 불필요) |
| `resources/routes.json` | 라우트 → 레이아웃 매핑 | `php artisan module:update sirsoft-jobfit --force` |
| `config/` | 확장 config | 설정 기본값은 settings 스키마와 어긋나지 않게 |
| `tests/` | 테스트 | 변경 범위만 필터 실행 |
| `CHANGELOG.md` | 변경 이력 | 버전 상향 시 항목 추가 (미기재 시 버전 상향 불가) |
| `docs/` | 개발자 문서 | 표면 변경 시 `php artisan ext:docgen` 재실행 |
<!-- @generated:directory-map END -->
