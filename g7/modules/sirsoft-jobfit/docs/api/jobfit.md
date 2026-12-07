# Jobfit API 레퍼런스

> **소유**: module `sirsoft-jobfit` · **생성**: `php artisan api:docgen` (실측 기반). @generated 블록은 재생성 시 갱신되며, 사람이 작성한 설명은 보존됩니다.

---

## TL;DR (5초 요약)

```text
1. 이 문서는 실제 API 호출로 실측한 Jobfit 엔드포인트 레퍼런스입니다
2. 각 엔드포인트: 메서드/URI/권한 + 요청 파라미터 표 + 요청 예시(raw HTTP) + 실측 응답 필드 표 + 응답 예시(envelope)
3. 응답 필드의 예시값·응답 예시 JSON 은 실제 호출 응답에서 관측된 값입니다
4. 갱신: 코드 변경 후 php artisan api:docgen 재실행
5. 설명(TODO) 칸은 사람이 채웁니다
```

---


### GET /api/modules/sirsoft-jobfit/me/jobfit/learning
<!-- @generated:start:api.modules.sirsoft-jobfit.me.jobfit.learning -->
- **라우트명**: `api.modules.sirsoft-jobfit.me.jobfit.learning`
- **컨트롤러**: `Modules\Sirsoft\Jobfit\Http\Controllers\User\TrendController@learning`
- **인증/권한**: `auth:sanctum`

**요청 파라미터**

_요청 파라미터 없음._

**요청 예시**

```http
GET /api/modules/sirsoft-jobfit/me/jobfit/learning HTTP/1.1
Host: api.example.com
Accept: application/json
Authorization: Bearer {YOUR_TOKEN}
```

**응답 필드** (`data` 내부)

_단건 응답: `data` 객체의 필드._

| 필드 | 타입 | 실측 예시값 | 용도/설명 |
| --- | --- | --- | --- |
| source | string | `personal` | <!-- TODO: 설명 --> |
| items | array | `[{"type":"certificate","title":"빅데이터분석기사","provider":"qne…` | <!-- TODO: 설명 --> |
| trend_date | string | `2026-12-07` | <!-- TODO: 설명 --> |
| has_portfolio | boolean | `true` | portfolio 여부 |

**응답 예시**

<!-- @probed -->

```http
HTTP/1.1 200
```

```json
{
    "success": true,
    "message": "학습 추천을 불러왔습니다.",
    "data": {
        "source": "personal",
        "items": [
            {
                "type": "certificate",
                "title": "빅데이터분석기사",
                "provider": "qnet",
                "provider_name": "Q-Net",
                "query": "빅데이터분석기사",
                "reason": "채용 흐름에서 데이터 분석 요구가 많아 한 단계 높은 분석 역량을 보여 줄 수 있어요.",
                "url": "https://www.q-net.or.kr/crf005.do?id=crf00501&gSite=Q&gId="
            },
            {
                "type": "course",
                "title": "Research Data Management and Sharing",
                "provider": "coursera",
                "provider_name": "Coursera",
                "query": "Research Data Management and Sharing",
                "reason": "포트폴리오의 보완할 점(연구 데이터·결과 정리)을 채우는 데 도움이 돼요.",
                "url": "https://www.coursera.org/search?query=Research%20Data%20Management%20and%20Sharing"
            },
            {
                "type": "course",
                "title": "Project Management Principles and Practices",
                "provider": "coursera",
                "provider_name": "Coursera",
                "query": "Project Management Principles and Practices",
                "reason": "공고에서 자주 찾는 연구과제 관리 역량의 근거가 약해 보완하면 좋아요.",
                "url": "https://www.coursera.org/search?query=Project%20Management%20Principles%20and%20Practices"
            },
            {
                "type": "certificate",
                "title": "컴퓨터활용능력 1급",
                "provider": "qnet",
                "provider_name": "Q-Net",
                "query": "컴퓨터활용능력 1급",
                "reason": "공고에서 문서 작성 능력을 자주 요구해 근거를 남겨 두면 좋아요.",
                "url": "https://www.q-net.or.kr/crf005.do?id=crf00501&gSite=Q&gId="
            }
        ],
        "trend_date": "2026-12-07",
        "has_portfolio": true
    }
}
```

**에러 응답**

| 상태코드 | 의미 | 발생 조건 |
| --- | --- | --- |
| 401 | Unauthenticated | 유효한 Bearer 토큰이 없거나 만료된 경우 |

<!-- @generated:end -->

**설명** <!-- TODO: 이 엔드포인트의 용도·주의사항·예시 시나리오를 작성하세요 -->


### GET /api/modules/sirsoft-jobfit/me/jobfit/matches
<!-- @generated:start:api.modules.sirsoft-jobfit.me.jobfit.matches.index -->
- **라우트명**: `api.modules.sirsoft-jobfit.me.jobfit.matches.index`
- **컨트롤러**: `Modules\Sirsoft\Jobfit\Http\Controllers\User\JobfitProfileController@matches`
- **인증/권한**: `auth:sanctum`

**요청 파라미터**

_요청 파라미터 없음._

**요청 예시**

```http
GET /api/modules/sirsoft-jobfit/me/jobfit/matches HTTP/1.1
Host: api.example.com
Accept: application/json
Authorization: Bearer {YOUR_TOKEN}
```

**응답 필드** (`data` 내부)

_단건 응답: `data` 객체의 필드._

| 필드 | 타입 | 실측 예시값 | 용도/설명 |
| --- | --- | --- | --- |
| matches | array | `[{"role_key":"manufacturing_quality","title":"제조 품질관리","r…` | <!-- TODO: 설명 --> |

**응답 예시**

<!-- @probed -->

```http
HTTP/1.1 200
```

```json
{
    "success": true,
    "message": "직무 추천을 불러왔습니다.",
    "data": {
        "matches": [
            {
                "role_key": "software_development",
                "title": "SW 개발",
                "requirement": {
                    "status": "partial",
                    "matched": [
                        "팀 프로젝트 경험"
                    ],
                    "next_step": [
                        "프로그래밍 기초",
                        "포트폴리오"
                    ]
                },
                "fit": {
                    "status": "explore",
                    "aligned_traits": [],
                    "caution_traits": []
                },
                "work_style": {
                    "tags": [
                        "문제 해결",
                        "깊은 집중",
                        "팀 협업"
                    ],
                    "senior_observation": "신입도 작은 기능을 맡아 문제를 해결하고, 코드 리뷰와 팀 회의로 작업 방식을 맞춥니다.",
                    "source": "파일럿 직무 카드"
                },
                "message": "SW 개발에서 이미 가진 요건은 팀 프로젝트 경험입니다. 다음 한 칸은 프로그래밍 기초, 포트폴리오입니다."
            },
            {
                "role_key": "public_health_admin",
                "title": "공공·보건 행정",
                "requirement": {
                    "status": "next_step",
                    "matched": [],
                    "next_step": [
                        "문서 작성",
                        "공공·보건 서비스 이해",
                        "일정 관리"
                    ]
                },
                "fit": {
                    "status": "aligned",
                    "aligned_traits": [
                        "정해진 절차"
                    ],
                    "caution_traits": []
                },
                "work_style": {
                    "tags": [
                        "사람 응대",
                        "정해진 절차",
                        "마감 압박"
                    ],
                    "senior_observation": "민원과 협력기관을 조율하며, 사업 일정과 공문·보고서 마감이 업무의 중심이 됩니다.",
                    "source": "파일럿 직무 카드"
                },
                "message": "공공·보건 행정은(는) 정해진 절차와 겹치는 일이 있습니다."
            },
            {
                "role_key": "manufacturing_quality",
                "title": "제조 품질관리",
                "requirement": {
                    "status": "next_step",
                    "matched": [],
                    "next_step": [
                        "스프레드시트 활용",
                        "업무 기록과 문서화",
                        "품질관리 기초"
                    ]
                },
                "fit": {
                    "status": "caution",
                    "aligned_traits": [
                        "정해진 절차"
                    ],
                    "caution_traits": [
                        "데이터와 기록"
                    ]
                },
                "work_style": {
                    "tags": [
                        "정해진 절차",
                        "데이터와 기록",
                        "부서 간 협업"
                    ],
                    "senior_observation": "신입은 검사 기록과 원인 정리를 맡고, 현장과 사무실을 오가며 품질 기준을 맞춥니다.",
                    "source": "파일럿 직무 카드"
                },
                "message": "제조 품질관리은(는) 데이터와 기록 성격이 있어, 지원 전 실제 업무 비중을 확인해 보세요."
            }
        ]
    }
}
```

**에러 응답**

| 상태코드 | 의미 | 발생 조건 |
| --- | --- | --- |
| 401 | Unauthenticated | 유효한 Bearer 토큰이 없거나 만료된 경우 |

<!-- @generated:end -->

**설명**

현재 로그인한 사용자의 상태표를 기준으로 파일럿 직무 카드 3개를 반환합니다. 각 카드는 `requirement`의 준비 요건 상태와 `fit`의 작업 방식 근거를 분리하며, `score`나 합격 가능성을 반환하지 않습니다. 대시보드는 프로필 저장 뒤 이 응답을 다시 읽어 다음 준비 항목을 표시합니다.


### DELETE /api/modules/sirsoft-jobfit/me/jobfit/portfolio
<!-- @generated:start:api.modules.sirsoft-jobfit.me.jobfit.portfolio.destroy -->
- **라우트명**: `api.modules.sirsoft-jobfit.me.jobfit.portfolio.destroy`
- **컨트롤러**: `Modules\Sirsoft\Jobfit\Http\Controllers\User\PortfolioController@destroy`
- **인증/권한**: `auth:sanctum`

**요청 파라미터**

_요청 파라미터 없음._

**요청 예시**

```http
DELETE /api/modules/sirsoft-jobfit/me/jobfit/portfolio HTTP/1.1
Host: api.example.com
Accept: application/json
Authorization: Bearer {YOUR_TOKEN}
```

**응답 필드** (`data` 내부)

_단건 응답: `data` 객체의 필드._

| 필드 | 타입 | 실측 예시값 | 용도/설명 |
| --- | --- | --- | --- |
| portfolio | null | `null` | <!-- TODO: 설명 --> |
| recommendations | array | `[]` | <!-- TODO: 설명 --> |
| limits | object | `{"pdf_max_kb":2048}` | <!-- TODO: 설명 --> |

**응답 예시**

<!-- @probed -->

```http
HTTP/1.1 200
```

```json
{
    "success": true,
    "message": "포트폴리오 정리를 지웠습니다.",
    "data": {
        "portfolio": null,
        "recommendations": [],
        "limits": {
            "pdf_max_kb": 2048
        }
    }
}
```

**에러 응답**

| 상태코드 | 의미 | 발생 조건 |
| --- | --- | --- |
| 401 | Unauthenticated | 유효한 Bearer 토큰이 없거나 만료된 경우 |

<!-- @generated:end -->

**설명** <!-- TODO: 이 엔드포인트의 용도·주의사항·예시 시나리오를 작성하세요 -->


### GET /api/modules/sirsoft-jobfit/me/jobfit/portfolio
<!-- @generated:start:api.modules.sirsoft-jobfit.me.jobfit.portfolio.show -->
- **라우트명**: `api.modules.sirsoft-jobfit.me.jobfit.portfolio.show`
- **컨트롤러**: `Modules\Sirsoft\Jobfit\Http\Controllers\User\PortfolioController@show`
- **인증/권한**: `auth:sanctum`

**요청 파라미터**

_요청 파라미터 없음._

**요청 예시**

```http
GET /api/modules/sirsoft-jobfit/me/jobfit/portfolio HTTP/1.1
Host: api.example.com
Accept: application/json
Authorization: Bearer {YOUR_TOKEN}
```

**응답 필드** (`data` 내부)

_단건 응답: `data` 객체의 필드._

| 필드 | 타입 | 실측 예시값 | 용도/설명 |
| --- | --- | --- | --- |
| portfolio | object | `{"github_url":"https:\/\/github.com\/your-github-id","pdf_name"…` | <!-- TODO: 설명 --> |
| recommendations | array | `[]` | <!-- TODO: 설명 --> |
| limits | object | `{"pdf_max_kb":2048}` | <!-- TODO: 설명 --> |

**응답 예시**

<!-- @probed -->

```http
HTTP/1.1 200
```

```json
{
    "success": true,
    "message": "포트폴리오 정리를 불러왔습니다.",
    "data": {
        "portfolio": {
            "github_url": "https://github.com/your-github-id",
            "pdf_name": null,
            "summary": {
                "headline": "센서 데이터를 다루는 AI 데이터 분석 지망생",
                "summary": "공과대학 4학년이며, 학부연구생으로 센서 데이터 전처리와 모델 평가를 맡았습니다. 팀 프로젝트에서 데이터 수집 앱을 만들었습니다.",
                "fields": [
                    "ai",
                    "it"
                ],
                "skills": [
                    {
                        "name": "Python",
                        "category": "language",
                        "evidence": "저장소 README 기술 스택에 명시"
                    },
                    {
                        "name": "PyTorch",
                        "category": "tool",
                        "evidence": "모델 학습 코드 저장소"
                    },
                    "... (총 6건 중 2건 표시)"
                ],
                "experiences": [
                    {
                        "title": "학부연구생",
                        "role": "데이터 전처리",
                        "period": "2025.03 ~ 2025.12",
                        "description": "센서 데이터 정제와 모델 평가를 맡았습니다.",
                        "source": "github"
                    }
                ],
                "strengths": [
                    "데이터 전처리 경험"
                ],
                "keywords": [
                    "AI",
                    "데이터 분석"
                ],
                "next_steps": [
                    "실험 결과를 문서로 정리하는 연습"
                ]
            },
            "model": "claude-opus-5-5",
            "analyzed_at": "2026-11-24T01:00:00+09:00"
        },
        "recommendations": [],
        "limits": {
            "pdf_max_kb": 2048
        }
    }
}
```

**에러 응답**

| 상태코드 | 의미 | 발생 조건 |
| --- | --- | --- |
| 401 | Unauthenticated | 유효한 Bearer 토큰이 없거나 만료된 경우 |

<!-- @generated:end -->

**설명** <!-- TODO: 이 엔드포인트의 용도·주의사항·예시 시나리오를 작성하세요 -->


### POST /api/modules/sirsoft-jobfit/me/jobfit/portfolio
<!-- @generated:start:api.modules.sirsoft-jobfit.me.jobfit.portfolio.analyze -->
- **라우트명**: `api.modules.sirsoft-jobfit.me.jobfit.portfolio.analyze`
- **컨트롤러**: `Modules\Sirsoft\Jobfit\Http\Controllers\User\PortfolioController@analyze`
- **인증/권한**: `auth:sanctum`

**요청 파라미터**

| 이름 | 위치 | 타입 | 필수 | 허용값 | 용도 |
| --- | --- | --- | --- | --- | --- |
| github_url | body | string | 아니오 | max 300 | GitHub 저장소 URL |
| pdf | body | file | 아니오 | max 2048 | <!-- TODO: 용도 --> |

**요청 예시**

```http
POST /api/modules/sirsoft-jobfit/me/jobfit/portfolio HTTP/1.1
Host: api.example.com
Accept: application/json
Authorization: Bearer {YOUR_TOKEN}
Content-Type: multipart/form-data; boundary=----G7ExampleBoundary

------G7ExampleBoundary
Content-Disposition: form-data; name="github_url"

https://example.com
------G7ExampleBoundary
Content-Disposition: form-data; name="pdf"; filename="example.pdf"
Content-Type: application/octet-stream

(바이너리 파일 내용)
------G7ExampleBoundary--
```

**응답 필드** (`data` 내부)

<!-- 실측 제외: http-422 — 응답 필드는 사람이 작성하세요. -->

**응답 예시**

<!-- 실측 제외: http-422 — 응답 예시는 사람이 작성하세요. -->

**에러 응답**

| 상태코드 | 의미 | 발생 조건 |
| --- | --- | --- |
| 401 | Unauthenticated | 유효한 Bearer 토큰이 없거나 만료된 경우 |
| 422 | Unprocessable Entity | 요청 파라미터가 검증 규칙을 위반한 경우 (`error.errors` 에 필드별 메시지) |

<!-- @generated:end -->

**설명** <!-- TODO: 이 엔드포인트의 용도·주의사항·예시 시나리오를 작성하세요 -->


### GET /api/modules/sirsoft-jobfit/me/jobfit/profile
<!-- @generated:start:api.modules.sirsoft-jobfit.me.jobfit.profile.show -->
- **라우트명**: `api.modules.sirsoft-jobfit.me.jobfit.profile.show`
- **컨트롤러**: `Modules\Sirsoft\Jobfit\Http\Controllers\User\JobfitProfileController@show`
- **인증/권한**: `auth:sanctum`

**요청 파라미터**

_요청 파라미터 없음._

**요청 예시**

```http
GET /api/modules/sirsoft-jobfit/me/jobfit/profile HTTP/1.1
Host: api.example.com
Accept: application/json
Authorization: Bearer {YOUR_TOKEN}
```

**응답 필드** (`data` 내부)

_단건 응답: `data` 객체의 필드._

| 필드 | 타입 | 실측 예시값 | 용도/설명 |
| --- | --- | --- | --- |
| region | string | `daegu-gyeongbuk` | <!-- TODO: 설명 --> |
| target_roles | array | `[]` | <!-- TODO: 설명 --> |
| prepared_requirement_keys | array | `[]` | <!-- TODO: 설명 --> |
| preferred_work_tags | array | `[]` | <!-- TODO: 설명 --> |
| avoid_work_tags | array | `[]` | <!-- TODO: 설명 --> |
| experience_summary | null | `null` | <!-- TODO: 설명 --> |
| interest_fields | array | `["ai","it"]` | <!-- TODO: 설명 --> |
| interest_note | null | `null` | <!-- TODO: 설명 --> |
| experience_note | null | `null` | <!-- TODO: 설명 --> |
| explore_note | null | `null` | <!-- TODO: 설명 --> |
| next_step | null | `null` | <!-- TODO: 설명 --> |
| created_at | string | `2026-10-12 13:13:31` | 생성 일시 |
| updated_at | string | `2026-10-12 13:13:31` | 최종 수정 일시 |

**응답 예시**

<!-- @probed -->

```http
HTTP/1.1 200
```

```json
{
    "success": true,
    "message": "자기상태표를 불러왔습니다.",
    "data": {
        "region": "daegu-gyeongbuk",
        "target_roles": [
            "software_development"
        ],
        "prepared_requirement_keys": [
            "team_project"
        ],
        "preferred_work_tags": [
            "structured_process"
        ],
        "avoid_work_tags": [
            "data_focus"
        ],
        "experience_summary": null,
        "interest_fields": [
            "ai",
            "it"
        ],
        "interest_note": null,
        "experience_note": null,
        "explore_note": null,
        "next_step": null,
        "created_at": "2026-10-12 13:13:31",
        "updated_at": "2026-11-10 01:50:57"
    }
}
```

**에러 응답**

| 상태코드 | 의미 | 발생 조건 |
| --- | --- | --- |
| 401 | Unauthenticated | 유효한 Bearer 토큰이 없거나 만료된 경우 |

<!-- @generated:end -->

**설명**

현재 로그인한 사용자의 자기상태표를 반환합니다. 상태표가 처음 조회되는 경우 기본 지역과 빈 배열을 가진 행을 생성하므로, 클라이언트는 `null` 프로필을 별도로 처리할 필요가 없습니다. 응답은 다른 사용자의 상태표를 포함하지 않습니다.


### PUT /api/modules/sirsoft-jobfit/me/jobfit/profile
<!-- @generated:start:api.modules.sirsoft-jobfit.me.jobfit.profile.update -->
- **라우트명**: `api.modules.sirsoft-jobfit.me.jobfit.profile.update`
- **컨트롤러**: `Modules\Sirsoft\Jobfit\Http\Controllers\User\JobfitProfileController@update`
- **인증/권한**: `auth:sanctum`

**요청 파라미터**

| 이름 | 위치 | 타입 | 필수 | 허용값 | 용도 |
| --- | --- | --- | --- | --- | --- |
| region | body | string | 예 | — | 지역/권역 |
| target_roles | body | array | 아니오 | max 5 | <!-- TODO: 용도 --> |
| prepared_requirement_keys | body | array | 아니오 | max 9 | <!-- TODO: 용도 --> |
| preferred_work_tags | body | array | 아니오 | max 8 | <!-- TODO: 용도 --> |
| avoid_work_tags | body | array | 아니오 | max 8 | <!-- TODO: 용도 --> |
| experience_summary | body | string | 아니오 | max 1000 | <!-- TODO: 용도 --> |
| interest_fields | body | array | 아니오 | max 8 | <!-- TODO: 용도 --> |
| interest_note | body | string | 아니오 | max 200 | <!-- TODO: 용도 --> |
| experience_note | body | string | 아니오 | max 1000 | <!-- TODO: 용도 --> |
| explore_note | body | string | 아니오 | max 200 | <!-- TODO: 용도 --> |
| next_step | body | string | 아니오 | max 200 | <!-- TODO: 용도 --> |

**요청 예시**

```http
PUT /api/modules/sirsoft-jobfit/me/jobfit/profile HTTP/1.1
Host: api.example.com
Accept: application/json
Authorization: Bearer {YOUR_TOKEN}
Content-Type: application/json

{
    "region": "예시값",
    "target_roles": [
        "예시값"
    ],
    "prepared_requirement_keys": [
        "예시값"
    ],
    "preferred_work_tags": [
        "예시값"
    ],
    "avoid_work_tags": [
        "예시값"
    ],
    "experience_summary": "예시값",
    "interest_fields": [
        "예시값"
    ],
    "interest_note": "예시값",
    "experience_note": "예시값",
    "explore_note": "예시값",
    "next_step": "예시값"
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
| 422 | Unprocessable Entity | 요청 파라미터가 검증 규칙을 위반한 경우 (`error.errors` 에 필드별 메시지) |

<!-- @generated:end -->

**설명**

현재 로그인한 사용자의 상태표를 저장합니다. 보낸 필드만 저장하고, 보내지 않은 필드는 그대로 둡니다(0.2.0+). 맞는자리 시절 필드(`region`·네 개의 배열·`experience_summary`)는 보낸 경우에만 허용 키를 검증합니다. 저장된 입력은 추천 조회의 근거로만 쓰이며, 심리 진단이나 합격 확률을 생성하지 않습니다.

**디딤돌 자기상태표 필드 (0.2.0+)** — 디딤돌 템플릿의 자기상태표 화면이 이 다섯 필드만 보냅니다. 조회 응답에도 같은 이름으로 포함됩니다.

| 이름 | 타입 | 제약 | 용도 |
| --- | --- | --- | --- |
| interest_fields | array \| null | 최대 8개, `mech` `elec` `chem` `it` `ai` `material` `energy` `infra` 중 중복 없이 | 관심 연구 분야 |
| interest_note | string \| null | 최대 200자 | 관심 있는 일 |
| experience_note | string \| null | 최대 1000자 | 해 본 경험 |
| explore_note | string \| null | 최대 200자 | 더 알아볼 것 |
| next_step | string \| null | 최대 200자 | 다음 한 칸 (이번 주에 해 볼 작은 행동) |


