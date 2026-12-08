# Trends API 레퍼런스

> **소유**: module `sirsoft-jobfit` · **생성**: `php artisan api:docgen` (실측 기반). @generated 블록은 재생성 시 갱신되며, 사람이 작성한 설명은 보존됩니다.

---

## TL;DR (5초 요약)

```text
1. 이 문서는 실제 API 호출로 실측한 Trends 엔드포인트 레퍼런스입니다
2. 각 엔드포인트: 메서드/URI/권한 + 요청 파라미터 표 + 요청 예시(raw HTTP) + 실측 응답 필드 표 + 응답 예시(envelope)
3. 응답 필드의 예시값·응답 예시 JSON 은 실제 호출 응답에서 관측된 값입니다
4. 갱신: 코드 변경 후 php artisan api:docgen 재실행
5. 설명(TODO) 칸은 사람이 채웁니다
```

---


### GET /api/modules/sirsoft-jobfit/trends/latest
<!-- @generated:start:api.modules.sirsoft-jobfit.trends.latest -->
- **라우트명**: `api.modules.sirsoft-jobfit.trends.latest`
- **컨트롤러**: `Modules\Sirsoft\Jobfit\Http\Controllers\User\TrendController@latest`
- **인증/권한**: 공개 (인증 불필요)

**요청 파라미터**

_요청 파라미터 없음._

**요청 예시**

```http
GET /api/modules/sirsoft-jobfit/trends/latest HTTP/1.1
Host: api.example.com
Accept: application/json
```

**응답 필드** (`data` 내부)

_단건 응답: `data` 객체의 필드._

| 필드 | 타입 | 실측 예시값 | 용도/설명 |
| --- | --- | --- | --- |
| trend | object | `{"report_date":"2026-12-07","status":"ready","stats":{"wi…` | <!-- TODO: 설명 --> |
| learning | object | `{"source":"general","items":[{"type":"course","title":"Py…` | <!-- TODO: 설명 --> |

**응답 예시**

<!-- @probed -->

```http
HTTP/1.1 200
```

```json
{
    "success": true,
    "message": "정출연 채용 트렌드를 불러왔습니다.",
    "data": {
        "trend": {
            "report_date": "2026-12-07",
            "status": "ready",
            "stats": {
                "window_days": 90,
                "as_of": "2026-12-07",
                "total": 66,
                "open_now": 4,
                "new_this_week": 4,
                "...": "(11개 키 생략, 총 16개)"
            },
            "analysis": {
                "headline": "90일 공고 66건 중 65건이 학사 이하도 지원 가능",
                "summary": "최근 90일 정출연 공고는 66건이며, 학사 이하가 지원할 수 있는 자리가 65건으로 대부분입니다. 재료(37건)·기계(25건)·화학(24건) 분야가 많고, 한국생산기술연구원이 20건을 냈습니다. 11월 중순 주간에 21건이 몰렸고, 지금 접수 중인 공고는 4건입니다.",
                "insights": [
                    {
                        "title": "마감 임박 2건 확인",
                        "detail": "한국표준과학연구원 위촉직은 12월 9일(D-2), 한국재료연구원 비정규직은 12월 13일(D-6)에 마감합니다."
                    },
                    {
                        "title": "공고는 몰아서 나온다",
                        "detail": "11월 2일 주간 14건, 11월 16일 주간 21건처럼 특정 주에 공고가 몰리므로 매주 확인하는 습관이 필요합니다."
                    },
                    {
                        "title": "대전·천안에 집중",
                        "detail": "근무지는 대전 30건, 천안 20건이 대부분이라 지역 이동 가능 여부를 미리 정해 두면 좋습니다."
                    }
                ],
                "hot_skills": [
                    "문서 작성(한글·엑셀·파워포인트)",
                    "연구비 집행·정산",
                    "연구과제 관리",
                    "데이터 분석",
                    "Python",
                    "... (총 7건 중 5건 표시)"
                ],
                "field_notes": [
                    {
                        "field": "material",
                        "note": "37건으로 가장 많고, 소재 정책 연구부터 초전도 큐비트 소자 제작까지 폭이 넓습니다."
                    },
                    {
                        "field": "mech",
                        "note": "25건이며 한국생산기술연구원 인턴·육아휴직대체 공고와 한국기계연구원 시험·터보기계 직무가 중심입니다."
                    },
                    {
                        "field": "chem",
                        "note": "24건이며 바이오파운드리, 한의학 임상연구 보조, 식품 공정 등 생명·식품 계열 공고가 섞여 있습니다."
                    }
                ],
                "...": "(1개 키 생략, 총 6개)"
            },
            "generated_at": "2026-12-07T11:49:02+00:00"
        },
        "learning": {
            "source": "general",
            "items": [
                {
                    "type": "course",
                    "title": "Python for Everybody",
                    "provider": "coursera",
                    "provider_name": "Coursera",
                    "query": "Python for Everybody",
                    "...": "(2개 키 생략, 총 7개)"
                },
                {
                    "type": "certificate",
                    "title": "데이터분석 준전문가(ADsP)",
                    "provider": "dataq",
                    "provider_name": "데이터자격검정",
                    "query": "ADsP",
                    "...": "(2개 키 생략, 총 7개)"
                },
                {
                    "type": "certificate",
                    "title": "일반기계기사",
                    "provider": "qnet",
                    "provider_name": "Q-Net",
                    "query": "일반기계기사",
                    "...": "(2개 키 생략, 총 7개)"
                },
                {
                    "type": "course",
                    "title": "Materials Science: 10 Things Every Engineer Should Know",
                    "provider": "coursera",
                    "provider_name": "Coursera",
                    "query": "Materials Science 10 Things Every Engineer Should Know",
                    "...": "(2개 키 생략, 총 7개)"
                }
            ],
            "trend_date": "2026-12-07",
            "has_portfolio": false
        }
    }
}
```

**에러 응답**

_대표 에러 없음 (공개 조회). <!-- TODO: 도메인 특이 에러가 있으면 보강 -->_

<!-- @generated:end -->

**설명** <!-- TODO: 이 엔드포인트의 용도·주의사항·예시 시나리오를 작성하세요 -->


