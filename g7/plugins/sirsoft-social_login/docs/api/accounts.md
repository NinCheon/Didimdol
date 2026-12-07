# Accounts API 레퍼런스

> **소유**: plugin `sirsoft-social_login` · **생성**: `php artisan api:docgen` (실측 기반). @generated 블록은 재생성 시 갱신되며, 사람이 작성한 설명은 보존됩니다.

---

## TL;DR (5초 요약)

```text
1. 이 문서는 실제 API 호출로 실측한 Accounts 엔드포인트 레퍼런스입니다
2. 각 엔드포인트: 메서드/URI/권한 + 요청 파라미터 표 + 요청 예시(raw HTTP) + 실측 응답 필드 표 + 응답 예시(envelope)
3. 응답 필드의 예시값·응답 예시 JSON 은 실제 호출 응답에서 관측된 값입니다
4. 갱신: 코드 변경 후 php artisan api:docgen 재실행
5. 설명(TODO) 칸은 사람이 채웁니다
```

---


### GET /api/plugins/sirsoft-social_login/accounts
<!-- @generated:start:api.plugins.sirsoft-social_login.accounts.index -->
- **라우트명**: `api.plugins.sirsoft-social_login.accounts.index`
- **컨트롤러**: `Plugins\Sirsoft\SocialLogin\Http\Controllers\Api\SocialAccountController@index`
- **인증/권한**: `auth:sanctum`

**요청 파라미터**

_요청 파라미터 없음._

**요청 예시**

```http
GET /api/plugins/sirsoft-social_login/accounts HTTP/1.1
Host: api.example.com
Accept: application/json
Authorization: Bearer {YOUR_TOKEN}
```

**응답 필드** (`data` 내부)

_단건 응답: `data` 객체의 필드._

| 필드 | 타입 | 실측 예시값 | 용도/설명 |
| --- | --- | --- | --- |
| providers | array | `[{"provider":"kakao","available":true,"linked":false,"ema…` | 제공자별 상태 — provider · available(사용 설정 + 키 준비) · linked · email(연결 시 제공자가 확인해 준 이메일) · linked_at · last_login_at |
| can_unlink_last | boolean | `true` | unlink last 수행 가능 여부 (권한 기반) |

**응답 예시**

<!-- @probed -->

```http
HTTP/1.1 200
```

```json
{
    "success": true,
    "message": "성공적으로 처리되었습니다.",
    "data": {
        "providers": [
            {
                "provider": "kakao",
                "available": true,
                "linked": false,
                "email": null,
                "linked_at": null,
                "last_login_at": null
            },
            {
                "provider": "google",
                "available": true,
                "linked": false,
                "email": null,
                "linked_at": null,
                "last_login_at": null
            }
        ],
        "can_unlink_last": true
    }
}
```

**에러 응답**

| 상태코드 | 의미 | 발생 조건 |
| --- | --- | --- |
| 401 | Unauthenticated | 유효한 Bearer 토큰이 없거나 만료된 경우 |

<!-- @generated:end -->

**설명** 로그인한 본인의 간편 로그인 연결 현황. `can_unlink_last` 가 false 면 간편 가입 회원이 비밀번호를 정하지 않아 마지막 연결을 해제할 수 없다.


### DELETE /api/plugins/sirsoft-social_login/accounts/{provider}
<!-- @generated:start:api.plugins.sirsoft-social_login.accounts.destroy -->
- **라우트명**: `api.plugins.sirsoft-social_login.accounts.destroy`
- **컨트롤러**: `Plugins\Sirsoft\SocialLogin\Http\Controllers\Api\SocialAccountController@destroy`
- **인증/권한**: `auth:sanctum`

**요청 파라미터**

| 이름 | 위치 | 타입 | 필수 | 허용값 | 용도 |
| --- | --- | --- | --- | --- | --- |
| provider | path | string | 예 | — | 대상 provider의 식별자 |

**요청 예시**

```http
DELETE /api/plugins/sirsoft-social_login/accounts/{provider} HTTP/1.1
Host: api.example.com
Accept: application/json
Authorization: Bearer {YOUR_TOKEN}
```

**응답 필드** (`data` 내부)

<!-- 실측 제외: unresolved-path-param — 응답 필드는 사람이 작성하세요. -->

**응답 예시**

<!-- 실측 제외: unresolved-path-param — 응답 예시는 사람이 작성하세요. -->

**에러 응답**

| 상태코드 | 의미 | 발생 조건 |
| --- | --- | --- |
| 401 | Unauthenticated | 유효한 Bearer 토큰이 없거나 만료된 경우 |
| 404 | Not Found | path 파라미터에 해당하는 리소스가 없는 경우 |

<!-- @generated:end -->

**설명** 연결 해제. 간편 가입 회원이 비밀번호를 정하지 않았고 이것이 마지막 연결이면 422 `last_login_method`. 연결이 없으면 404.


### POST /api/plugins/sirsoft-social_login/accounts/{provider}/link
<!-- @generated:start:api.plugins.sirsoft-social_login.accounts.link -->
- **라우트명**: `api.plugins.sirsoft-social_login.accounts.link`
- **컨트롤러**: `Plugins\Sirsoft\SocialLogin\Http\Controllers\Api\SocialAccountController@link`
- **인증/권한**: `auth:sanctum`

**요청 파라미터**

| 이름 | 위치 | 타입 | 필수 | 허용값 | 용도 |
| --- | --- | --- | --- | --- | --- |
| provider | path | string | 예 | — | 대상 provider의 식별자 |

**요청 예시**

```http
POST /api/plugins/sirsoft-social_login/accounts/{provider}/link HTTP/1.1
Host: api.example.com
Accept: application/json
Authorization: Bearer {YOUR_TOKEN}
```

**응답 필드** (`data` 내부)

<!-- 실측 제외: unresolved-path-param — 응답 필드는 사람이 작성하세요. -->

**응답 예시**

<!-- 실측 제외: unresolved-path-param — 응답 예시는 사람이 작성하세요. -->

**에러 응답**

| 상태코드 | 의미 | 발생 조건 |
| --- | --- | --- |
| 401 | Unauthenticated | 유효한 Bearer 토큰이 없거나 만료된 경우 |
| 404 | Not Found | path 파라미터에 해당하는 리소스가 없는 경우 |

<!-- @generated:end -->

**설명** 연결 시작. 2분짜리 연결 시작값이 담긴 `/plugins/sirsoft-social_login/{provider}/redirect?link=…` 주소를 돌려주며, 화면은 그 주소로 페이지 전체 이동한다. 이미 같은 제공자가 연결돼 있으면 422 `provider_linked`.


