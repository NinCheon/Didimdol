# Signup API 레퍼런스

> **소유**: plugin `sirsoft-social_login` · **생성**: `php artisan api:docgen` (실측 기반). @generated 블록은 재생성 시 갱신되며, 사람이 작성한 설명은 보존됩니다.

---

## TL;DR (5초 요약)

```text
1. 이 문서는 실제 API 호출로 실측한 Signup 엔드포인트 레퍼런스입니다
2. 각 엔드포인트: 메서드/URI/권한 + 요청 파라미터 표 + 요청 예시(raw HTTP) + 실측 응답 필드 표 + 응답 예시(envelope)
3. 응답 필드의 예시값·응답 예시 JSON 은 실제 호출 응답에서 관측된 값입니다
4. 갱신: 코드 변경 후 php artisan api:docgen 재실행
5. 설명(TODO) 칸은 사람이 채웁니다
```

---


### POST /api/plugins/sirsoft-social_login/signup
<!-- @generated:start:api.plugins.sirsoft-social_login.signup.store -->
- **라우트명**: `api.plugins.sirsoft-social_login.signup.store`
- **컨트롤러**: `Plugins\Sirsoft\SocialLogin\Http\Controllers\Api\SocialSessionController@signup`
- **인증/권한**: 공개 (인증 불필요)

**요청 파라미터**

| 이름 | 위치 | 타입 | 필수 | 허용값 | 용도 |
| --- | --- | --- | --- | --- | --- |
| signup_ticket | body | string | 예 | max 128 | 콜백이 /auth/social#signup= 로 넘긴 가입 확인값 (30분, 가입 성공 시 소멸) |
| name | body | string | 예 | max 255 | 대상의 이름/명칭 |
| nickname | body | string | 아니오 | max 50 | 닉네임 |
| email | body | string | 아니오 | max 255 | 이메일 주소 |
| language | body | string | 아니오 | `ko`, `en` | 언어 코드 |
| agree_terms | body | string | 아니오 | — | 이용약관 동의 (accepted — "1"/true) |
| agree_privacy | body | string | 아니오 | — | 개인정보처리방침 동의 (accepted) |
| verification_token | body | string | 예 | — | <!-- TODO: 용도 --> |
| use_avatar | body | boolean | 아니오 | — | <!-- TODO: 용도 --> |
| preferred_currency | body | string | 아니오 | — | 다른 확장(이커머스)이 코어 가입 규칙 필터로 덧붙인 필드 — 일반 가입과 같은 규칙 |
| preferred_shipping_country | body | string | 아니오 | — | 다른 확장(이커머스)이 코어 가입 규칙 필터로 덧붙인 필드 — 일반 가입과 같은 규칙 |
| member_type | body | string | 아니오 | — | <!-- TODO: 용도 --> |

> 이 엔드포인트는 확장이 파라미터를 추가할 수 있습니다 (`core.auth.register_validation_rules`).

**요청 예시**

```http
POST /api/plugins/sirsoft-social_login/signup HTTP/1.1
Host: api.example.com
Accept: application/json
Content-Type: application/json

{
    "signup_ticket": "예시값",
    "name": "예시 이름",
    "nickname": "예시 이름",
    "email": "user@example.com",
    "language": "ko",
    "agree_terms": "예시값",
    "agree_privacy": "예시값",
    "verification_token": "{YOUR_TOKEN}",
    "use_avatar": true,
    "preferred_currency": "예시값",
    "preferred_shipping_country": "KR",
    "member_type": "예시값"
}
```

**응답 필드** (`data` 내부)

<!-- 실측 제외: http-422 — 응답 필드는 사람이 작성하세요. -->

**응답 예시**

<!-- 실측 제외: http-422 — 응답 예시는 사람이 작성하세요. -->

**에러 응답**

| 상태코드 | 의미 | 발생 조건 |
| --- | --- | --- |
| 422 | Unprocessable Entity | 요청 파라미터가 검증 규칙을 위반한 경우 (`error.errors` 에 필드별 메시지) |

<!-- @generated:end -->

**설명** 간편 가입. 코어 가입(AuthService::register)을 그대로 거치고, 일반 가입과 같은 검증 규칙(코어 가입 규칙 필터 포함)을 쓰되 비밀번호만 뺀다. 제공자가 확인한 이메일이 있으면 그것을 쓰고, 없으면 email 필수. 이메일이 이미 회원이면 422(email.unique / email_exists). 성공 시 201 + 토큰.


### POST /api/plugins/sirsoft-social_login/signup/preview
<!-- @generated:start:api.plugins.sirsoft-social_login.signup.preview -->
- **라우트명**: `api.plugins.sirsoft-social_login.signup.preview`
- **컨트롤러**: `Plugins\Sirsoft\SocialLogin\Http\Controllers\Api\SocialSessionController@preview`
- **인증/권한**: 공개 (인증 불필요)

**요청 파라미터**

| 이름 | 위치 | 타입 | 필수 | 허용값 | 용도 |
| --- | --- | --- | --- | --- | --- |
| ticket | body | string | 예 | max 128 | 콜백이 /auth/social# 로 넘긴 일회용 확인값 (로그인 2분 · 가입 30분, 한 번만 사용) |

**요청 예시**

```http
POST /api/plugins/sirsoft-social_login/signup/preview HTTP/1.1
Host: api.example.com
Accept: application/json
Content-Type: application/json

{
    "ticket": "예시값"
}
```

**응답 필드** (`data` 내부)

<!-- 실측 제외: side-effectful-write — 응답 필드는 사람이 작성하세요. -->

**응답 예시**

<!-- 실측 제외: side-effectful-write — 응답 예시는 사람이 작성하세요. -->

**에러 응답**

| 상태코드 | 의미 | 발생 조건 |
| --- | --- | --- |
| 422 | Unprocessable Entity | 요청 파라미터가 검증 규칙을 위반한 경우 (`error.errors` 에 필드별 메시지) |

<!-- @generated:end -->

**설명** 가입 양식 미리 채우기 — provider · name · email · email_locked(제공자가 확인한 이메일이면 true, 바꿀 수 없음). 확인값을 소모하지 않는다.


