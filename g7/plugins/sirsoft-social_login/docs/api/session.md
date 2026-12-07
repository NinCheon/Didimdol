# Session API 레퍼런스

> **소유**: plugin `sirsoft-social_login` · **생성**: `php artisan api:docgen` (실측 기반). @generated 블록은 재생성 시 갱신되며, 사람이 작성한 설명은 보존됩니다.

---

## TL;DR (5초 요약)

```text
1. 이 문서는 실제 API 호출로 실측한 Session 엔드포인트 레퍼런스입니다
2. 각 엔드포인트: 메서드/URI/권한 + 요청 파라미터 표 + 요청 예시(raw HTTP) + 실측 응답 필드 표 + 응답 예시(envelope)
3. 응답 필드의 예시값·응답 예시 JSON 은 실제 호출 응답에서 관측된 값입니다
4. 갱신: 코드 변경 후 php artisan api:docgen 재실행
5. 설명(TODO) 칸은 사람이 채웁니다
```

---


### POST /api/plugins/sirsoft-social_login/session
<!-- @generated:start:api.plugins.sirsoft-social_login.session.exchange -->
- **라우트명**: `api.plugins.sirsoft-social_login.session.exchange`
- **컨트롤러**: `Plugins\Sirsoft\SocialLogin\Http\Controllers\Api\SocialSessionController@exchange`
- **인증/권한**: 공개 (인증 불필요)

**요청 파라미터**

| 이름 | 위치 | 타입 | 필수 | 허용값 | 용도 |
| --- | --- | --- | --- | --- | --- |
| ticket | body | string | 예 | max 128 | 콜백이 /auth/social# 로 넘긴 일회용 확인값 (로그인 2분 · 가입 30분, 한 번만 사용) |

**요청 예시**

```http
POST /api/plugins/sirsoft-social_login/session HTTP/1.1
Host: api.example.com
Accept: application/json
Content-Type: application/json

{
    "ticket": "예시값"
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

**설명** 로그인 확인값을 토큰으로 바꾼다. 코어 로그인과 같은 응답(user · token · token_type). 잠긴 계정 423, 비활성 계정·2단계 인증 사이트 403, 만료·재사용 422 `ticket_invalid`.


