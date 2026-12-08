# 그누보드7 맞는자리 모듈 — 에이전트 가이드

> 이 문서는 이 모듈을 수정하는 에이전트·확장개발자를 위한 것입니다. 도입 검토·운영 관점은 [README.md](README.md) 를 보세요.

## TL;DR (5초 요약)

```text
1. 유형: 모듈 (sirsoft-jobfit) — 정부출연연구기관 공고 수집(기관 게시판·잡알리오)·채용 트렌드 분석·학습 추천·포트폴리오 정리·멘토링 미팅룸을 소유
2. 확장 방식: 공개 인턴 공고 API·인증 API 를 소비하는 화면, 수집 기관은 InstituteBoards 에 추가
3. 건드리면 안 되는 것: 합격 확률·심리 진단·주관적 자기평가 추가, robots·봇 차단 우회, AI 가 쓴 주소를 그대로 링크
4. 작업 위치: `modules/_bundled/sirsoft-jobfit` — 활성 디렉토리 직접 수정 금지
5. 반영: `php artisan module:update sirsoft-jobfit --force`
```

## 1. 이 확장은 무엇인가

<!-- @intent START -->
디딤돌 직무 탐색 모듈이다. 다섯 가지를 소유한다.

1. **정부출연연구기관 채용 공고 수집** — 국가과학기술연구회 소관 정부출연연구기관의 홈페이지 채용 게시판과 공공기관 채용정보시스템(잡알리오, `AlioSource`)을 매일 한 번 읽어 공고를 모은다. 인턴(연구·체험형·행정)은 제목으로, 그 밖의 채용은 「일반 채용(job)」으로 고른 뒤 학력 요건(`EducationEligibility`, 잡알리오는 상세의 「학력정보」 칸)을 확인한다 — 학사 이하 근거가 있으면 자동 공개 설정대로, 석사·박사만 받으면 숨김, 판정 불가인 일반 채용은 확인 대기. 잡알리오 공고 중 기관 게시판에서 이미 넣은 것(같은 기관·±14일·같은 제목)은 건너뛴다. 실행은 서버 cron(`/etc/cron.d/didimdol-collect`)이 맡는다 — Laravel `schedule:run` 은 이 서버에 등록돼 있지 않다.
2. **채용 트렌드 분석** — 매일 수집 뒤 `sirsoft-jobfit:analyze-trends` 가 최근 90일 공고(숨김 포함)를 집계하고(`TrendStatsBuilder` — 숫자의 단일 출처), Claude 가 그 집계와 공고 요건 발췌를 읽어 한 줄 요약·눈여겨볼 점·자주 찾는 역량·누구에게나 맞는 학습 추천을 쓴다(`AnthropicTrendAdvisor`). 날짜별 한 건(`jobfit_trend_reports`). AI 가 실패하면 집계만 저장한다(stats_only). 홈 배너가 가장 최근 분석을 보여 준다.
3. **학습 추천** — 포트폴리오 정리 결과(분야·역량·경험·보완점, 객관적 자료)와 그날의 트렌드로 강의(Coursera·edX·K-MOOC)·자격증(Q-Net·데이터자격검정)을 고른다(`LearningService`). 주소는 AI 가 아니라 서버가 공급처 검색 화면으로 만든다(`LearningLinks`). 개인 추천은 「트렌드 날짜 + 포트폴리오 정리 시각」 기준으로 하루 캐시한다.
4. **포트폴리오 정리** — GitHub·PDF 를 Claude 로 정리해 저장하고, 잘 맞는 공고를 추천한다.
5. **멘토링 미팅룸** — 멘토링 게시판(sirsoft-board `mentoring`) 질문 글 하나에 미팅룸 하나. 멘티(질문 작성자)와 그 질문을 맡은 멘토 두 사람만 언제든 들어가 채팅한다(`MentoringService`). 멘토 자리는 비어 있다가 멘토 권한 회원이 들어오거나 시간을 제안·수락하면 그 사람이 맡는다(조건부 갱신이라 먼저 맡은 한 사람). 시간 제안·수락은 만날 시각을 알리는 안내일 뿐 입장을 막지 않는다(2026-12-08 결정). 실시간 서버 없이 2초 간격 신호(sync)로 위치·메시지를 주고받는다. 위치는 모듈 캐시에 몇 초만, 메시지만 저장한다.

수집 원칙: 수집기 이름(`DidimdolInternshipCollector`)을 숨기지 않고, 목록·상세를 읽기 전마다 robots.txt 를 확인한다(`RobotsPolicy`). 자동 수집을 막은 사이트와 서버에서 접속되지 않는 사이트는 `InstituteBoards::UNAVAILABLE` 에 사유와 함께 둔다. 차단을 우회하지 않는다.

주관적 자기평가(AI 직무검사·AI 자기상태표)는 2026-12-07 에 없앴다 — 데이터베이스에는 CV·포트폴리오 같은 객관적인 자료만 둔다. 디딤돌 AI 엔진(`DidimdolEngineClient`)은 이제 공고 원문 읽기(`/v1/postings/read`)에만 쓴다.
<!-- @intent END -->

## 2. 디렉토리 지도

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

## 3. 핵심 흐름

<!-- @intent START -->
공고 수집은 `sirsoft-jobfit:collect-internships`(관리자 「지금 수집」 도 같은 경로) → `InternshipService::collect()` → `InternshipCollector`. 기관 게시판마다 robots 확인 → 목록 해석 → `InternshipClassifier` 로 후보를 고름 → 상세 본문의 학력 요건으로 공개·숨김·확인 대기 → 이미 있는 공고(`source`+`source_key`)는 건너뜀 → 저장. 이어서 잡알리오에서 기관명으로 찾아 같은 방식으로 더한다(`source=alio`). 관리자가 입력한 마감일·공개 상태는 수집이 덮어쓰지 않는다.

트렌드는 `sirsoft-jobfit:analyze-trends` → `TrendService::analyze()` → `JobfitInternshipRepositoryInterface::recentForTrend()` → `TrendStatsBuilder::build()` → `TrendAdvisorInterface::analyze()` → `TrendAnalysis::normalize()` → `JobfitTrendReportRepositoryInterface::saveForDate()`. 공개 API `GET trends/latest` 가 최근 분석과 공통 학습 추천을, `GET me/jobfit/learning` 이 맞춤 추천을 낸다.

멘토링 미팅룸은 `MentoringController` → `MentoringService` → `JobfitMentoringRepositoryInterface` + `MentoringPostLookupInterface`(게시판 모듈의 `PostRepositoryInterface` 로 질문 글 작성자를 읽는다). 모든 주소는 질문 글 번호(`{post}`)로 방을 찾고 처음 열 때 만든다. 빈 방에 멘토가 입장하거나 시간을 내면 `claimMentor()`(멘토 자리가 비었을 때만 쓰는 조건부 갱신)로 자리를 맡고, 그 사이 다른 멘토가 맡았으면 403 `seat_taken`. 멘티가 낸 제안은 그 방의 멘토(자리가 비었으면 멘토 누구나)가 수락하고 수락한 멘토가 자리를 맡는다. 멘토가 낸 제안은 멘티가 수락·거절한다. 수락하면 나머지 제안은 한 트랜잭션에서 닫힌다. 일정 취소는 멘토 자리를 비우지 않는다(탈퇴 정리만 비운다). 입장·신호·메시지는 참여자일 때만(아니면 403).

사용자 화면 공고 목록은 공개 상태이면서 접수 중(마감일이 오늘 이후, 또는 마감일을 모르면 게시 후 `expire_days` 일 이내)인 공고만 낸다.
<!-- @intent END -->

## 4. 확장점

<!-- @generated:extension-points-summary START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 확장점 | 수 | 상세 |
|---|---|---|
| 발행 훅 | 0개 | [발행 훅](docs/extension-points.md#발행-훅) |
| 구독 훅 | 7개 | [구독 훅](docs/extension-points.md#구독-훅) |
| 훅 리스너 | 3개 | [훅 리스너](docs/extension-points.md#훅-리스너) |
| 레이아웃 확장 | 0개 | [레이아웃 확장](docs/extension-points.md#레이아웃-확장) |
| 미들웨어 | 0개 | [미들웨어](docs/extension-points.md#미들웨어) |
| 브로드캐스트 채널 | 0개 | [브로드캐스트 채널](docs/extension-points.md#브로드캐스트-채널) |
| 스케줄 | 2개 | [스케줄](docs/extension-points.md#스케줄) |
| 알림 정의 | 0개 | [알림 정의](docs/extension-points.md#알림-정의) |
<!-- @generated:extension-points-summary END -->

<!-- @intent START -->
훅은 발행하지 않는다. 다른 확장은 공개 API(`/internships`, `/trends/latest`)와 인증 API 를 읽기 전용으로 소비한다. 수집 기관을 늘리거나 게시판 주소가 바뀌면 `InstituteBoards::BOARDS` 한 곳만 고치고(분야·소재지는 `InstituteCatalog` — 잡알리오도 이 목록의 기관명으로 찾는다), 저장해 둔 실제 목록 HTML 로 `InstituteBoardSourceTest`·`AlioSourceTest` 와 같은 형태의 회귀 테스트를 추가한다. 학습 추천 공급처는 `LearningLinks::PROVIDERS` 한 곳에 둔다(구조화 출력 스키마의 enum 도 여기서 나온다). 분야 키는 자기상태표·직무 탐색·템플릿 필터와 같은 어휘(mech/elec/chem/it/ai/material/energy/infra)를 쓴다.
<!-- @intent END -->

## 5. 수정 시 동반 의무

- [ ] `_bundled` 에서만 수정하고 `php artisan module:update sirsoft-jobfit --force` 로 반영
- [ ] manifest version 상향 시 `package.json` · `package-lock.json` · `composer.json` 동기화 + CHANGELOG 기재
- [ ] 스키마 변경 시 마이그레이션(한국어 comment + `down()`) + 기설치본 백필용 업그레이드 스텝
- [ ] API 표면 변경 시 `php artisan api:docgen --scope=module:sirsoft-jobfit` 재실행 + `docs/api/**` 갱신
- [ ] 다국어 키 추가 시 ko·en 동시 반영 + 번들 ja 언어팩 증분 동기화
- [ ] 직무·태그를 바꾸면 템플릿 상태표 옵션, FormRequest 허용값, 서비스 카탈로그를 함께 검증
- [ ] 추천 문구를 바꿀 때 합격 가능성·탈락 가능성·진단 표현이 없는지 검토
- [ ] 미팅룸 응답 형식(state·enter·sync)이 바뀌면 템플릿 `MeetingRoom` 컴포넌트와 `didimdol/mentoring_detail.json` 미팅룸 카드를 함께 맞춘다
- [ ] 트렌드 집계 키(`TrendStatsBuilder::build()`)가 바뀌면 템플릿 홈 트렌드 배너(`didimdol/home.json`)를 함께 맞춘다
- [ ] 이 서버는 `schedule:run` 이 없다 — 매일 작업(수집·트렌드)을 더하면 `/etc/cron.d/didimdol-collect` 도 맞춘다

## 6. 금지 패턴

<!-- @intent START -->
| 금지 | 올바른 사용 | 이유 |
|---|---|---|
| 합격 가능성 점수 또는 합격 단정 | 요건 상태와 다음 준비 항목을 표시 | 근거 없는 확률은 서비스 목적과 어긋난다 |
| 주관적 자기평가(성향 검사·자기 점수) 다시 추가 | CV·포트폴리오 같은 객관적 자료만 저장 | 2026-12-07 결정 — 데이터베이스에는 객관적인 정보만 둔다 |
| 트렌드 숫자를 AI 가 계산하게 함 | `TrendStatsBuilder` 가 집계하고 AI 는 문장만 | 숫자의 단일 출처가 둘이면 배너와 근거가 갈린다 |
| AI 가 쓴 강의 주소를 그대로 링크 | `LearningLinks` 가 공급처 검색 주소를 만든다 | 생성형 모델의 주소는 없는 페이지일 수 있다 |
| 미팅룸 참여 판정을 화면에서만 | 서비스가 입장·신호·메시지마다 참여자를 판정 | 화면 조건은 우회할 수 있다 — 대화는 두 사람만 읽어야 한다 |
| 미팅룸 위치 신호를 DB 에 저장 | 모듈 캐시에 몇 초만 | 2초마다 오는 값이다 — 저장하면 쓰기 폭주이고 개인 기록이 된다 |
| 템플릿에서 임의 태그를 저장 | FormRequest와 카탈로그가 함께 허용하는 태그만 사용 | 추천 근거가 비어 있는 데이터를 막는다 |
<!-- @intent END -->

## 7. 테스트 실행

<!-- @generated:test-commands START — ext:docgen 이 갱신. 이 블록 안은 직접 수정하지 않는다 -->
| 종류 | 개수 | 위치 |
|---|---|---|
| PHPUnit | 19개 | `modules/_bundled/sirsoft-jobfit/tests` |
| Vitest | 0개 | — |
| Playwright | 0개 | — |
| 시나리오 매니페스트 | 0개 | — |

기저 TestCase: `tests/ModuleTestCase.php` — 확장 테스트는 이 클래스를 상속합니다 (`Tests\TestCase` 직접 상속 금지).

```bash
# PHPUnit (변경 범위만) (Bash)
php vendor/bin/phpunit modules/_bundled/sirsoft-jobfit/tests --filter='<대상클래스>'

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
