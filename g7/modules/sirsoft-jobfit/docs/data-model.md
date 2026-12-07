# 맞는자리 — 데이터 모델

> 모델·소유 테이블·마이그레이션·Enum · 진입점: [AGENTS.md](../AGENTS.md)

## 모델

<!-- @generated:models START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 모델 | 테이블 | fillable | 관계 | 특성 |
|---|---|---|---|---|
| `JobfitInternship` | `jobfit_internships` | 25 | - | - |
| `JobfitMentoringMessage` | `jobfit_mentoring_messages` | 3 | user→User | - |
| `JobfitMentoringRoom` | `jobfit_mentoring_rooms` | 6 | mentee→User, mentor→User, slots→JobfitMentoringSlot | - |
| `JobfitMentoringSlot` | `jobfit_mentoring_slots` | 6 | proposer→User | - |
| `JobfitPortfolio` | `jobfit_portfolios` | 6 | user→User | - |
| `JobfitProfile` | `jobfit_user_profiles` | 12 | user→User | - |
| `JobfitTrendReport` | `jobfit_trend_reports` | 6 | - | - |
<!-- @generated:models END -->

<!-- @intent START -->
상태표는 사용자당 한 행이다. 관심 직무·준비 요건·선호 및 주의 작업 특성은 순서가 중요한 도메인 값이 아니므로 JSON 배열로 저장하며, 사용자 계정 삭제 시 함께 삭제된다.
<!-- @intent END -->

## 소유 테이블

<!-- @generated:tables START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 테이블 | 모델 |
|---|---|
| `jobfit_checkins` | - |
| `jobfit_didimdol_states` | - |
| `jobfit_experience_cards` | - |
| `jobfit_internships` | `JobfitInternship` |
| `jobfit_mentoring_messages` | `JobfitMentoringMessage` |
| `jobfit_mentoring_rooms` | `JobfitMentoringRoom` |
| `jobfit_mentoring_slots` | `JobfitMentoringSlot` |
| `jobfit_portfolios` | `JobfitPortfolio` |
| `jobfit_rest_notes` | - |
| `jobfit_trend_reports` | `JobfitTrendReport` |
| `jobfit_user_profiles` | `JobfitProfile` |
<!-- @generated:tables END -->

<!-- @intent START -->
`jobfit_user_profiles`는 이 모듈만 소유한다. 다른 확장은 직접 모델을 수정하지 말고, 필요한 경우 인증 API를 통해 사용자 상태표를 갱신한다.
<!-- @intent END -->

## 마이그레이션

<!-- @generated:migrations START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
마이그레이션 12개.

| 파일 | 생성 테이블 | 변경 테이블 | down() |
|---|---|---|---|
| `2026_10_12_000001_create_jobfit_user_profiles_table.php` | `jobfit_user_profiles` | `jobfit_user_profiles` | ✅ |
| `2026_11_08_000001_add_didimdol_notes_to_jobfit_user_profiles_table.php` | - | `jobfit_user_profiles` | ✅ |
| `2026_11_08_000002_create_jobfit_internships_table.php` | `jobfit_internships` | `jobfit_internships` | ✅ |
| `2026_11_09_000001_create_jobfit_portfolios_table.php` | `jobfit_portfolios` | `jobfit_portfolios` | ✅ |
| `2026_11_10_000001_create_jobfit_rest_notes_table.php` | `jobfit_rest_notes` | `jobfit_rest_notes` | ✅ |
| `2026_11_18_000001_create_jobfit_didimdol_tables.php` | `jobfit_didimdol_states`, `jobfit_experience_cards`, `jobfit_checkins` | `jobfit_didimdol_states`, `jobfit_experience_cards`, `jobfit_checkins` | ✅ |
| `2026_11_23_000001_add_job_test_result_to_jobfit_user_profiles_table.php` | - | `jobfit_user_profiles` | ✅ |
| `2026_11_24_000001_add_content_to_jobfit_internships_table.php` | - | `jobfit_internships` | ✅ |
| `2026_11_30_000001_add_content_summary_to_jobfit_internships_table.php` | - | `jobfit_internships` | ✅ |
| `2026_12_07_000001_create_jobfit_mentoring_tables.php` | `jobfit_mentoring_rooms`, `jobfit_mentoring_slots`, `jobfit_mentoring_messages` | `jobfit_mentoring_rooms`, `jobfit_mentoring_slots`, `jobfit_mentoring_messages` | ✅ |
| `2026_12_07_000002_drop_removed_self_report_tables.php` | `jobfit_rest_notes`, `jobfit_didimdol_states`, `jobfit_experience_cards`, `jobfit_checkins` | `jobfit_user_profiles`, `jobfit_rest_notes`, `jobfit_didimdol_states`, `jobfit_experience_cards`, `jobfit_checkins` | ✅ |
| `2026_12_07_000003_create_jobfit_trend_reports_table.php` | `jobfit_trend_reports` | `jobfit_trend_reports` | ✅ |
<!-- @generated:migrations END -->

<!-- @intent START -->
초기 마이그레이션은 사용자당 하나의 상태표만 허용하는 고유 키를 둔다. 필드를 추가하거나 배열의 의미를 바꿀 때는 새 마이그레이션과 기설치본 보정 업그레이드 단계를 함께 제공한다.
<!-- @intent END -->

## Enum

<!-- @generated:enums START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| Enum | backing | case 수 | case |
|---|---|---|---|
| `InternshipCategory` | `string` | 4 | `research`, `experience`, `admin`, `job` |
| `InternshipStatus` | `string` | 3 | `pending`, `published`, `hidden` |
| `InternshipTarget` | `string` | 3 | `enrolled`, `expected`, `graduate` |
| `MemberType` | `string` | 2 | `user`, `mentor` |
| `MentoringRole` | `string` | 3 | `mentee`, `mentor`, `visitor` |
| `MentoringRoomStatus` | `string` | 2 | `scheduling`, `confirmed` |
| `MentoringSlotStatus` | `string` | 4 | `proposed`, `accepted`, `declined`, `withdrawn` |
| `WorkStyle` | `string` | 4 | `analyze`, `make`, `talk`, `plan` |
<!-- @generated:enums END -->

<!-- @intent START -->
현재 지역·직무·태그는 파일럿 카탈로그에 한정된 내부 어휘라 별도 Enum을 두지 않는다. 저장 상태나 공개 분류처럼 수명주기가 있는 값이 추가되면 PHP Backed Enum으로 승격한다.
<!-- @intent END -->

## Repository

<!-- @generated:repositories START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 클래스 | 종류 | 설명 |
|---|---|---|
| `JobfitInternshipRepository` | 구현 | - |
| `JobfitInternshipRepositoryInterface` | 인터페이스 | - |
| `JobfitMentoringRepository` | 구현 | - |
| `JobfitMentoringRepositoryInterface` | 인터페이스 | 멘토링 미팅룸 · 일정 제안 · 채팅 메시지 |
| `JobfitPortfolioRepository` | 구현 | - |
| `JobfitPortfolioRepositoryInterface` | 인터페이스 | - |
| `JobfitProfileRepository` | 구현 | - |
| `JobfitProfileRepositoryInterface` | 인터페이스 | - |
| `JobfitTrendReportRepository` | 구현 | - |
| `JobfitTrendReportRepositoryInterface` | 인터페이스 | 정부출연연구기관 채용 트렌드 분석 |
| `MemberRoleRepository` | 구현 | - |
| `MemberRoleRepositoryInterface` | 인터페이스 | - |
<!-- @generated:repositories END -->

<!-- @intent START -->
Service는 `JobfitProfileRepositoryInterface`만 의존한다. 사용자 ID 기준 조회와 upsert를 Repository로 한정해, 추천 계산이 데이터 접근 방식에 묶이지 않도록 한다.
<!-- @intent END -->
