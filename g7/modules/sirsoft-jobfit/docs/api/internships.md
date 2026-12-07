# Internships API 레퍼런스

> **소유**: module `sirsoft-jobfit` · **생성**: `php artisan api:docgen` (실측 기반). @generated 블록은 재생성 시 갱신되며, 사람이 작성한 설명은 보존됩니다.

---

## TL;DR (5초 요약)

```text
1. 이 문서는 실제 API 호출로 실측한 Internships 엔드포인트 레퍼런스입니다
2. 각 엔드포인트: 메서드/URI/권한 + 요청 파라미터 표 + 요청 예시(raw HTTP) + 실측 응답 필드 표 + 응답 예시(envelope)
3. 응답 필드의 예시값·응답 예시 JSON 은 실제 호출 응답에서 관측된 값입니다
4. 갱신: 코드 변경 후 php artisan api:docgen 재실행
5. 설명(TODO) 칸은 사람이 채웁니다
```

---


### GET /api/modules/sirsoft-jobfit/admin/internships
<!-- @generated:start:api.modules.sirsoft-jobfit.admin.internships.index -->
- **라우트명**: `api.modules.sirsoft-jobfit.admin.internships.index`
- **컨트롤러**: `Modules\Sirsoft\Jobfit\Http\Controllers\Admin\InternshipAdminController@index`
- **인증/권한**: `auth:sanctum` + `permission:sirsoft-jobfit.internships.read`

**요청 파라미터**

| 이름 | 위치 | 타입 | 필수 | 허용값 | 용도 |
| --- | --- | --- | --- | --- | --- |
| status | query | string | 아니오 | — | 상태 필터 (해당 상태의 항목만 조회) |
| deadline | query | string | 아니오 | — | `missing` 이면 마감일을 아직 모르는 공고만 |
| q | query | string | 아니오 | max 100 | 검색어 (부분 일치) |
| page | query | integer | 아니오 | min 1 | 조회할 페이지 번호 (1부터 시작) |
| per_page | query | integer | 아니오 | min 1, max 100 | 페이지당 항목 수 |

**요청 예시**

```http
GET /api/modules/sirsoft-jobfit/admin/internships?status=%EC%98%88%EC%8B%9C%EA%B0%92&deadline=%EC%98%88%EC%8B%9C%EA%B0%92&q=%EC%98%88%EC%8B%9C%EA%B0%92&page=1&per_page=1 HTTP/1.1
Host: api.example.com
Accept: application/json
Authorization: Bearer {YOUR_TOKEN}
```

**응답 필드** (`data` 내부)

_목록 응답: `data.data[]` 배열 항목의 필드._

| 필드 | 타입 | 실측 예시값 | 용도/설명 |
| --- | --- | --- | --- |
| id | integer | `42` | 기본 키 (내부 식별자) |
| institute | object | `{"code":"kitech","name":"한국생산기술연구원"}` | 기관 코드(`etri` 등)와 기관명 |
| title | string | `2026년 제26차 직원(체험형인턴) 공개채용` | 제목 |
| category | string | `experience` | 공고 구분 — `research`(연구 인턴)·`experience`(체험형 인턴)·`admin`(행정 인턴). 제목 키워드로 판정 |
| fields | array | `["mech","material"]` | 관련 분야 키 (기관 기준 — 자기상태표와 같은 어휘) |
| targets | array | `[]` | 원문에서 확인된 지원 대상 (`enrolled` 재학·`expected` 졸업예정·`graduate` 학사 졸업). 확인 못 하면 빈 배열 |
| region | string | `천안` | 근무 지역 (기관 소재지) |
| posted_on | string | `2026-11-08` | 게시일 (목록에 날짜가 없는 게시판은 처음 수집한 날) |
| apply_start_on | string | `2026-11-06` | 접수 시작일 (모르면 null) |
| apply_end_on | string | `2026-11-16` | 접수 마감일 (모르면 null — 화면은 「원문 확인」) |
| d_day | integer | `8` | 오늘부터 마감일까지 남은 일수 (음수면 마감, 마감일을 모르면 null) |
| is_closed | boolean | `false` | closed 여부 |
| official_url | string | `https://recruit.kitech.re.kr/announce…` | official URL |
| source_url | string | `https://recruit.kitech.re.kr/announce…` | source URL |
| status | string | `pending` | 상태 값 (도메인별 상태 집합 — 사람이 읽는 라벨은 status_label, UI 변형은 status_variant 참조) |
| deadline_origin | string | `list` | 마감일 출처 — `list`(게시판 목록)·`title`(제목)·`page`(원문 본문)·`manual`(관리자 입력) |
| original_url | null | `null` | original URL |
| detail_checked_at | string | `2026-11-08T15:10:11+00:00` | detail checked 일시 |

**응답 예시**

<!-- @probed -->

```http
HTTP/1.1 200
```

```json
{
    "success": true,
    "message": "정부출연연구기관 인턴 공고를 불러왔습니다.",
    "data": {
        "data": [
            {
                "id": 294,
                "institute": {
                    "code": "kims",
                    "name": "한국재료연구원"
                },
                "title": "2026년 5차 청년인턴 모집 공고",
                "category": "experience",
                "fields": [
                    "material"
                ],
                "targets": [
                    "enrolled",
                    "expected",
                    "graduate"
                ],
                "region": "창원",
                "posted_on": "2026-12-04",
                "apply_start_on": "2026-12-04",
                "apply_end_on": "2026-12-15",
                "d_day": 8,
                "is_closed": false,
                "official_url": "https://www.kims.re.kr/v17/bbx/board.php?bx_table=03_05&wr_id=661",
                "source_url": "https://www.kims.re.kr/v17/bbx/board.php?bx_table=03_05&wr_id=661",
                "status": "published",
                "deadline_origin": "page",
                "original_url": null,
                "detail_checked_at": "2026-12-04T21:11:18+00:00"
            },
            {
                "id": 293,
                "institute": {
                    "code": "kitech",
                    "name": "한국생산기술연구원"
                },
                "title": "2026년 제39차 직원(체험형인턴) 공개채용",
                "category": "experience",
                "fields": [
                    "mech",
                    "material"
                ],
                "targets": [],
                "region": "천안",
                "posted_on": "2026-12-04",
                "apply_start_on": null,
                "apply_end_on": null,
                "d_day": null,
                "is_closed": false,
                "official_url": "https://recruit.kitech.re.kr/announcement/detail/133",
                "source_url": "https://recruit.kitech.re.kr/announcement/detail/133",
                "status": "pending",
                "deadline_origin": null,
                "original_url": null,
                "detail_checked_at": "2026-12-03T21:10:39+00:00"
            },
            "... (총 25건 중 2건 표시)"
        ],
        "meta": {
            "current_page": 1,
            "last_page": 6,
            "per_page": 25,
            "total": 148
        },
        "abilities": {
            "can_update": true,
            "can_delete": true
        },
        "settings": {
            "auto_publish": true,
            "expire_days": 30
        }
    }
}
```

**에러 응답**

| 상태코드 | 의미 | 발생 조건 |
| --- | --- | --- |
| 401 | Unauthenticated | 유효한 Bearer 토큰이 없거나 만료된 경우 |
| 403 | Forbidden | 요구 권한(`sirsoft-jobfit.internships.read`)이 없는 경우 |
| 422 | Unprocessable Entity | 요청 파라미터가 검증 규칙을 위반한 경우 (`error.errors` 에 필드별 메시지) |

<!-- @generated:end -->

**설명** 수집한 공고 전체(모든 상태)와 수집 설정(`settings`)을 돌려준다. 관리자 화면 「정부출연연구기관 인턴 공고」 가 쓴다.


### POST /api/modules/sirsoft-jobfit/admin/internships/collect
<!-- @generated:start:api.modules.sirsoft-jobfit.admin.internships.collect -->
- **라우트명**: `api.modules.sirsoft-jobfit.admin.internships.collect`
- **컨트롤러**: `Modules\Sirsoft\Jobfit\Http\Controllers\Admin\InternshipAdminController@collect`
- **인증/권한**: `auth:sanctum` + `permission:sirsoft-jobfit.internships.update`

**요청 파라미터**

_요청 파라미터 없음._

**요청 예시**

```http
POST /api/modules/sirsoft-jobfit/admin/internships/collect HTTP/1.1
Host: api.example.com
Accept: application/json
Authorization: Bearer {YOUR_TOKEN}
```

**응답 필드** (`data` 내부)

_단건 응답: `data` 객체의 필드._

| 필드 | 타입 | 실측 예시값 | 용도/설명 |
| --- | --- | --- | --- |
| boards | integer | `19` | <!-- TODO: 설명 --> |
| failed_boards | integer | `0` | <!-- TODO: 설명 --> |
| blocked_boards | integer | `0` | <!-- TODO: 설명 --> |
| scanned | integer | `223` | <!-- TODO: 설명 --> |
| matched | integer | `28` | <!-- TODO: 설명 --> |
| created | integer | `1` | <!-- TODO: 설명 --> |
| known | integer | `27` | <!-- TODO: 설명 --> |
| refreshed | integer | `0` | <!-- TODO: 설명 --> |
| ineligible | integer | `0` | <!-- TODO: 설명 --> |
| unverified | integer | `0` | <!-- TODO: 설명 --> |
| alio_created | integer | `0` | <!-- TODO: 설명 --> |
| alio_failed | integer | `0` | <!-- TODO: 설명 --> |
| content_read | integer | `0` | <!-- TODO: 설명 --> |
| content_failed | integer | `0` | <!-- TODO: 설명 --> |
| content_published | integer | `0` | <!-- TODO: 설명 --> |
| content_hidden | integer | `0` | <!-- TODO: 설명 --> |
| summarized | integer | `0` | <!-- TODO: 설명 --> |
| summary_failed | integer | `0` | <!-- TODO: 설명 --> |

**응답 예시**

<!-- @probed -->

```http
HTTP/1.1 200
```

```json
{
    "success": true,
    "message": "수집을 마쳤습니다. 새 공고 0건, 마감일 새로 확인 0건.",
    "data": {
        "boards": 19,
        "failed_boards": 0,
        "blocked_boards": 0,
        "scanned": 227,
        "matched": 138,
        "created": 0,
        "known": 138,
        "refreshed": 0,
        "ineligible": 0,
        "unverified": 0,
        "alio_created": 0,
        "alio_failed": 0,
        "content_read": 0,
        "content_failed": 0,
        "content_published": 0,
        "content_hidden": 0,
        "summarized": 0,
        "summary_failed": 0
    }
}
```

**에러 응답**

| 상태코드 | 의미 | 발생 조건 |
| --- | --- | --- |
| 401 | Unauthenticated | 유효한 Bearer 토큰이 없거나 만료된 경우 |
| 403 | Forbidden | 요구 권한(`sirsoft-jobfit.internships.update`)이 없는 경우 |

<!-- @generated:end -->

**설명** 각 기관 채용 게시판 첫 쪽을 지금 바로 읽어 새 공고를 저장한다 (매일 스케줄과 같은 경로). 기관 수만큼 외부 요청을 보내므로 1~2분 걸릴 수 있고, 분당 6회로 제한한다. 응답 `data` 는 수집 통계. 공고 내용 AI 정리는 건마다 1~2분 걸려 이 요청에서는 하지 않는다 — `summarized`·`summary_failed` 는 항상 0 이고, 정리는 매일 수집 명령(`sirsoft-jobfit:collect-internships`)과 `sirsoft-jobfit:summarize-internships` 가 한다.


### PUT /api/modules/sirsoft-jobfit/admin/internships/settings
<!-- @generated:start:api.modules.sirsoft-jobfit.admin.internships.settings.update -->
- **라우트명**: `api.modules.sirsoft-jobfit.admin.internships.settings.update`
- **컨트롤러**: `Modules\Sirsoft\Jobfit\Http\Controllers\Admin\InternshipAdminController@updateSettings`
- **인증/권한**: `auth:sanctum` + `permission:sirsoft-jobfit.internships.update`

**요청 파라미터**

| 이름 | 위치 | 타입 | 필수 | 허용값 | 용도 |
| --- | --- | --- | --- | --- | --- |
| auto_publish | body | boolean | 아니오 | — | 새로 모은 공고를 바로 공개할지 (끄면 확인 대기) |
| expire_days | body | integer | 아니오 | min 7, max 90 | 마감일을 모르는 공고를 게시일부터 사용자 화면에 보일 일수 |

**요청 예시**

```http
PUT /api/modules/sirsoft-jobfit/admin/internships/settings HTTP/1.1
Host: api.example.com
Accept: application/json
Authorization: Bearer {YOUR_TOKEN}
Content-Type: application/json

{
    "auto_publish": true,
    "expire_days": 1
}
```

**응답 필드** (`data` 내부)

<!-- 실측 제외: http-422 — 응답 필드는 사람이 작성하세요. -->

**응답 예시**

<!-- 실측 제외: http-422 — 응답 예시는 사람이 작성하세요. -->

**에러 응답**

| 상태코드 | 의미 | 발생 조건 |
| --- | --- | --- |
| 401 | Unauthenticated | 유효한 Bearer 토큰이 없거나 만료된 경우 |
| 403 | Forbidden | 요구 권한(`sirsoft-jobfit.internships.update`)이 없는 경우 |
| 422 | Unprocessable Entity | 요청 파라미터가 검증 규칙을 위반한 경우 (`error.errors` 에 필드별 메시지) |

<!-- @generated:end -->

**설명** 수집 설정을 저장한다. 보낸 항목만 바뀐다.


### DELETE /api/modules/sirsoft-jobfit/admin/internships/{internship}
<!-- @generated:start:api.modules.sirsoft-jobfit.admin.internships.destroy -->
- **라우트명**: `api.modules.sirsoft-jobfit.admin.internships.destroy`
- **컨트롤러**: `Modules\Sirsoft\Jobfit\Http\Controllers\Admin\InternshipAdminController@destroy`
- **인증/권한**: `auth:sanctum` + `permission:sirsoft-jobfit.internships.delete`

**요청 파라미터**

| 이름 | 위치 | 타입 | 필수 | 허용값 | 용도 |
| --- | --- | --- | --- | --- | --- |
| internship | path | string | 예 | — | 대상 internship의 식별자 |

**요청 예시**

```http
DELETE /api/modules/sirsoft-jobfit/admin/internships/{internship} HTTP/1.1
Host: api.example.com
Accept: application/json
Authorization: Bearer {YOUR_TOKEN}
```

**응답 필드** (`data` 내부)



<!-- 실측 응답에 필드 없음(빈 목록 등) — 데이터가 있는 상태로 재실측하거나 사람이 작성. -->

**응답 예시**

<!-- @probed -->

```http
HTTP/1.1 200
```

```json
{
    "success": true,
    "message": "공고를 삭제했습니다.",
    "data": null
}
```

**에러 응답**

| 상태코드 | 의미 | 발생 조건 |
| --- | --- | --- |
| 401 | Unauthenticated | 유효한 Bearer 토큰이 없거나 만료된 경우 |
| 403 | Forbidden | 요구 권한(`sirsoft-jobfit.internships.delete`)이 없는 경우 |
| 404 | Not Found | path 파라미터에 해당하는 리소스가 없는 경우 |

<!-- @generated:end -->

**설명** 공고를 삭제한다. 기관 게시판에 공고가 남아 있으면 다음 수집 때 다시 들어오므로, 보이지 않게 하려면 `PATCH` 로 `hidden` 처리한다.


### PATCH /api/modules/sirsoft-jobfit/admin/internships/{internship}
<!-- @generated:start:api.modules.sirsoft-jobfit.admin.internships.update -->
- **라우트명**: `api.modules.sirsoft-jobfit.admin.internships.update`
- **컨트롤러**: `Modules\Sirsoft\Jobfit\Http\Controllers\Admin\InternshipAdminController@update`
- **인증/권한**: `auth:sanctum` + `permission:sirsoft-jobfit.internships.update`

**요청 파라미터**

| 이름 | 위치 | 타입 | 필수 | 허용값 | 용도 |
| --- | --- | --- | --- | --- | --- |
| internship | path | string | 예 | — | 대상 internship의 식별자 |
| status | body | string | 아니오 | — | 공개 상태 — `pending`·`published`·`hidden` |
| category | body | string | 아니오 | — | 공고 구분 수정 (`research`·`experience`·`admin`) |
| apply_start_on | body | date | 아니오 | — | 접수 시작일 (`Y-m-d`, 빈 값이면 지움) |
| apply_end_on | body | date | 아니오 | — | 접수 마감일 (`Y-m-d`, 빈 값이면 지움). 입력하면 출처가 `manual` 이 되어 수집이 덮어쓰지 않는다 |
| targets | body | array | 아니오 | — | 지원 대상 키 배열 |

**요청 예시**

```http
PATCH /api/modules/sirsoft-jobfit/admin/internships/{internship} HTTP/1.1
Host: api.example.com
Accept: application/json
Authorization: Bearer {YOUR_TOKEN}
Content-Type: application/json

{
    "status": "예시값",
    "category": "예시값",
    "apply_start_on": "2026-01-01",
    "apply_end_on": "2026-01-01",
    "targets": [
        "예시값"
    ]
}
```

**응답 필드** (`data` 내부)

<!-- 실측 제외: http-422 — 응답 필드는 사람이 작성하세요. -->

**응답 예시**

<!-- 실측 제외: http-422 — 응답 예시는 사람이 작성하세요. -->

**에러 응답**

| 상태코드 | 의미 | 발생 조건 |
| --- | --- | --- |
| 401 | Unauthenticated | 유효한 Bearer 토큰이 없거나 만료된 경우 |
| 403 | Forbidden | 요구 권한(`sirsoft-jobfit.internships.update`)이 없는 경우 |
| 404 | Not Found | path 파라미터에 해당하는 리소스가 없는 경우 |
| 422 | Unprocessable Entity | 요청 파라미터가 검증 규칙을 위반한 경우 (`error.errors` 에 필드별 메시지) |

<!-- @generated:end -->

**설명** 공개 상태·구분·접수 기간·지원 대상을 고친다. 보낸 항목만 바뀐다.


### GET /api/modules/sirsoft-jobfit/internships
<!-- @generated:start:api.modules.sirsoft-jobfit.internships.index -->
- **라우트명**: `api.modules.sirsoft-jobfit.internships.index`
- **컨트롤러**: `Modules\Sirsoft\Jobfit\Http\Controllers\User\InternshipController@index`
- **인증/권한**: 공개 (인증 불필요)

**요청 파라미터**

| 이름 | 위치 | 타입 | 필수 | 허용값 | 용도 |
| --- | --- | --- | --- | --- | --- |
| field | query | string | 아니오 | — | 관련 분야 키로 거르기 (`mech`·`elec`·`chem`·`it`·`ai`·`material`·`energy`·`infra`) |
| target | query | string | 아니오 | — | 지원 대상으로 거르기 (`enrolled`·`expected`·`graduate`) |
| q | query | string | 아니오 | max 100 | 검색어 (부분 일치) |
| sort | query | string | 아니오 | — | 정렬 기준 (필드명, `-` 접두 시 내림차순) |
| include_closed | query | boolean | 아니오 | — | true 면 마감된 공고도 포함 (기본은 접수 중만) |
| page | query | integer | 아니오 | min 1 | 조회할 페이지 번호 (1부터 시작) |
| per_page | query | integer | 아니오 | min 1, max 50 | 페이지당 항목 수 |

**요청 예시**

```http
GET /api/modules/sirsoft-jobfit/internships?field=%EC%98%88%EC%8B%9C%EA%B0%92&target=%EC%98%88%EC%8B%9C%EA%B0%92&q=%EC%98%88%EC%8B%9C%EA%B0%92&sort=%EC%98%88%EC%8B%9C%EA%B0%92&include_closed=1&page=1&per_page=1 HTTP/1.1
Host: api.example.com
Accept: application/json
```

**응답 필드** (`data` 내부)

_목록 응답: `data.data[]` 배열 항목의 필드._

| 필드 | 타입 | 실측 예시값 | 용도/설명 |
| --- | --- | --- | --- |
| id | integer | `43` | 기본 키 (내부 식별자) |
| institute | object | `{"code":"etri","name":"한국전자통신연구원"}` | 기관 코드(`etri` 등)와 기관명 |
| title | string | `[한국전자통신연구원] 2027년 동계 연구연수생(청년인턴) 공개채용 공고` | 제목 |
| category | string | `research` | 공고 구분 — `research`(연구 인턴)·`experience`(체험형 인턴)·`admin`(행정 인턴). 제목 키워드로 판정 |
| fields | array | `["it","ai","elec"]` | 관련 분야 키 (기관 기준 — 자기상태표와 같은 어휘) |
| targets | array | `["enrolled","expected"]` | 원문에서 확인된 지원 대상 (`enrolled` 재학·`expected` 졸업예정·`graduate` 학사 졸업). 확인 못 하면 빈 배열 |
| region | string | `대전` | 근무 지역 (기관 소재지) |
| posted_on | string | `2026-10-30` | 게시일 (목록에 날짜가 없는 게시판은 처음 수집한 날) |
| apply_start_on | string | `2026-10-30` | 접수 시작일 (모르면 null) |
| apply_end_on | string | `2026-11-09` | 접수 마감일 (모르면 null — 화면은 「원문 확인」) |
| d_day | integer | `1` | 오늘부터 마감일까지 남은 일수 (음수면 마감, 마감일을 모르면 null) |
| is_closed | boolean | `false` | closed 여부 |
| official_url | string | `https://www.etri.re.kr/kor/bbs/view.e…` | official URL |
| source_url | string | `https://www.etri.re.kr/kor/bbs/view.e…` | source URL |

**응답 예시**

<!-- @probed -->

```http
HTTP/1.1 200
```

```json
{
    "success": true,
    "message": "정부출연연구기관 인턴 공고를 불러왔습니다.",
    "data": {
        "data": [
            {
                "id": 290,
                "institute": {
                    "code": "kriss",
                    "name": "한국표준과학연구원"
                },
                "title": "2026년 7차 위촉직 공개채용",
                "category": "job",
                "fields": [
                    "elec",
                    "material"
                ],
                "targets": [],
                "region": "대전",
                "posted_on": "2026-11-25",
                "apply_start_on": "2026-11-25",
                "apply_end_on": "2026-12-09",
                "d_day": 2,
                "is_closed": false,
                "official_url": "https://www.kriss.re.kr/board.es?mid=a10502020000&bid=0006&act=view&list_no=63960",
                "source_url": "https://www.kriss.re.kr/board.es?mid=a10502020000&bid=0006&act=view&list_no=63960"
            },
            {
                "id": 291,
                "institute": {
                    "code": "kims",
                    "name": "한국재료연구원"
                },
                "title": "2026년 9차 비정규직 모집 공고",
                "category": "job",
                "fields": [
                    "material"
                ],
                "targets": [
                    "expected"
                ],
                "region": "창원",
                "posted_on": "2026-12-02",
                "apply_start_on": "2026-12-02",
                "apply_end_on": "2026-12-13",
                "d_day": 6,
                "is_closed": false,
                "official_url": "https://www.kims.re.kr/v17/bbx/board.php?bx_table=03_05&wr_id=658",
                "source_url": "https://www.kims.re.kr/v17/bbx/board.php?bx_table=03_05&wr_id=658"
            },
            "... (총 5건 중 2건 표시)"
        ],
        "meta": {
            "current_page": 1,
            "last_page": 1,
            "per_page": 25,
            "total": 5
        }
    }
}
```

**에러 응답**

| 상태코드 | 의미 | 발생 조건 |
| --- | --- | --- |
| 422 | Unprocessable Entity | 요청 파라미터가 검증 규칙을 위반한 경우 (`error.errors` 에 필드별 메시지) |

<!-- @generated:end -->

**설명** 사용자 화면용. 공개 상태이고 접수 중인 공고만 돌려준다 — 마감일이 오늘 이후이거나, 마감일을 모르면 게시 후 `expire_days` 일 이내. 정렬은 `deadline`(마감 임박순, 마감일 모름은 뒤로)·`latest`(최신 게시순).


### GET /api/modules/sirsoft-jobfit/internships/{id}
<!-- @generated:start:api.modules.sirsoft-jobfit.internships.show -->
- **라우트명**: `api.modules.sirsoft-jobfit.internships.show`
- **컨트롤러**: `Modules\Sirsoft\Jobfit\Http\Controllers\User\InternshipController@show`
- **인증/권한**: 공개 (인증 불필요)

**요청 파라미터**

| 이름 | 위치 | 타입 | 필수 | 허용값 | 용도 |
| --- | --- | --- | --- | --- | --- |
| id | path | string | 예 | — | 대상 리소스의 식별자 |

**요청 예시**

```http
GET /api/modules/sirsoft-jobfit/internships/{id} HTTP/1.1
Host: api.example.com
Accept: application/json
```

**응답 필드** (`data` 내부)

<!-- 실측 제외: unresolved-path-param — 응답 필드는 사람이 작성하세요. -->

**응답 예시**

<!-- 실측 제외: unresolved-path-param — 응답 예시는 사람이 작성하세요. -->

**에러 응답**

| 상태코드 | 의미 | 발생 조건 |
| --- | --- | --- |
| 404 | Not Found | path 파라미터에 해당하는 리소스가 없는 경우 |

<!-- @generated:end -->

**설명** 공개 공고 한 건. 마감된 공고도 보이며(`is_closed`), 숨김·삭제된 공고는 404.

목록과 같은 필드에 더해 `content` 를 싣는다 — 기관 홈페이지의 공고 본문·첨부 파일을 읽었으면 객체, 아니면 `null`.
기계적으로 뽑은 원문 글자(본문·첨부 text)는 싣지 않는다. 표가 풀리고 화면 잔재가 섞여 그대로는 읽을 수 없어, 화면은 AI 정리만 보여 준다.

| 필드 | 타입 | 설명 |
| --- | --- | --- |
| content.summary | object\|null | Claude 가 원문을 항목별로 정리한 결과. 아직 정리하지 않았거나 실패했으면 `null` |
| content.summary.overview | string | 공고를 2~3문장으로 |
| content.summary.highlights[] | {label, value}[] | 「한눈에 보기」 핵심 4~6개 (모집 인원·학력·근무 기간·근무지 등) |
| content.summary.education | string | 학력 요건 한 줄 (없으면 빈 문자열) |
| content.summary.apply_start · apply_end | string | 접수 기간 `YYYY-MM-DD` (없으면 빈 문자열). 수집기가 마감일을 못 찾은 공고는 이 값으로 `apply_end_on` 을 채운다 |
| content.summary.apply_end_text | string | 마감 일시 원문 표기 (예: `2026. 8. 14.(금) 18:00까지`) |
| content.summary.groups[] | object | 모집 분야 묶음 — 근무지(본원·분원)가 나뉘면 근무지마다, 아니면 직군별 또는 하나. `name`·`location`·`summary`·`positions[]` |
| content.summary.groups[].positions[] | object | 모집 분야마다 `name`·`summary`(한 문장)·`headcount`·`department`·`location`·`period`·`pay`(문자열, 모르면 빈 문자열)와 `duties`·`requirements`·`preferred`·`majors`·`notes`(문자열 배열) |
| content.summary.position_count | integer | 전체 모집 분야 수 |
| content.summary.eligibility · preferred · benefits · process · documents · how_to_apply · contact · notes | string[] | 공통 지원 자격·우대 사항·처우·전형 절차(순서대로)·제출 서류·지원 방법·문의처·유의 사항 |
| content.summary.conditions · schedule | {label, value}[] | 근무 조건·일정 |
| content.summarized_at | string\|null | 정리한 시각 (ISO 8601) |
| content.attachments[] | object | 첨부 파일 `name`·`url`(http(s) 주소만, 없으면 빈 문자열)·`ext`·`status`(`ok`·`skipped_form`(제출 양식)·그 밖의 읽기 실패) |
| content.read_at | string | 원문을 읽은 시각 (ISO 8601) |

```json
{
    "content": {
        "summary": {
            "overview": "한국원자력연구원이 2026년 하반기 인턴연구원을 공개채용하는 공고입니다. 20개 분야에서 총 21명을 뽑습니다.",
            "highlights": [{ "label": "모집 인원", "value": "20개 분야 21명" }, { "label": "근무지", "value": "대전·경주·부산(기장)" }],
            "education": "학사 학위 소지자(분야에 따라 학사 이상)",
            "apply_start": "", "apply_end": "", "apply_end_text": "",
            "groups": [
                {
                    "name": "대전", "location": "대전", "summary": "방사선 안전·재료·로봇·AI 등 17개 분야, 17명",
                    "positions": [
                        {
                            "name": "방사선 측정 및 교정", "summary": "방사선측정기 교정과 기준 방사선장 관리를 돕는 자리",
                            "headcount": "1명", "department": "", "location": "", "period": "", "pay": "",
                            "duties": ["방사선 안전관리 장비 교정 기술 획득"], "requirements": ["학력: 학사"], "preferred": [],
                            "majors": ["방사선학", "원자력공학 등 관련전공"], "notes": ["참여과제기간: 2026. 1. 1. ~ 2027. 06. 30."]
                        }
                    ]
                }
            ],
            "position_count": 20,
            "eligibility": [], "preferred": [], "benefits": [], "process": [], "contact": [],
            "conditions": [{ "label": "신분", "value": "인턴연구원" }],
            "schedule": [{ "label": "게시일", "value": "2026.07.31" }],
            "documents": ["채용서류 반환청구서 (붙임2 양식, 반환 청구 시)"],
            "how_to_apply": ["기관 홈페이지 공고의 '채용지원 바로가기'를 통해 지원"],
            "notes": ["분야별 상세 내용은 (붙임1) 연수제안서 모음 참고"]
        },
        "summarized_at": "2026-11-30T06:41:12+00:00",
        "attachments": [
            { "name": "(붙임1) 연수제안서 모음.pdf", "url": "https://www.kaeri.re.kr/...", "ext": ".pdf", "status": "ok" }
        ],
        "read_at": "2026-11-24T05:10:40+00:00"
    }
}
```


