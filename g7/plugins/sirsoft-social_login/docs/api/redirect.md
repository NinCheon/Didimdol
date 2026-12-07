# Redirect API 레퍼런스

> **소유**: plugin `sirsoft-social_login` · **생성**: `php artisan api:docgen` (실측 기반). @generated 블록은 재생성 시 갱신되며, 사람이 작성한 설명은 보존됩니다.

---

## TL;DR (5초 요약)

```text
1. 이 문서는 실제 API 호출로 실측한 Redirect 엔드포인트 레퍼런스입니다
2. 각 엔드포인트: 메서드/URI/권한 + 요청 파라미터 표 + 요청 예시(raw HTTP) + 실측 응답 필드 표 + 응답 예시(envelope)
3. 응답 필드의 예시값·응답 예시 JSON 은 실제 호출 응답에서 관측된 값입니다
4. 갱신: 코드 변경 후 php artisan api:docgen 재실행
5. 설명(TODO) 칸은 사람이 채웁니다
```

---


### GET /plugins/sirsoft-social_login/{provider}/redirect
<!-- @generated:start:web.plugins.sirsoft-social_login.redirect -->
- **라우트명**: `web.plugins.sirsoft-social_login.redirect`
- **컨트롤러**: `Plugins\Sirsoft\SocialLogin\Http\Controllers\Web\SocialRedirectController@redirect`
- **인증/권한**: 공개 (인증 불필요)

**요청 파라미터**

| 이름 | 위치 | 타입 | 필수 | 허용값 | 용도 |
| --- | --- | --- | --- | --- | --- |
| provider | path | string | 예 | — | 대상 provider의 식별자 |

**요청 예시**

```http
GET /plugins/sirsoft-social_login/{provider}/redirect HTTP/1.1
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

**설명** 브라우저가 페이지 전체로 오는 주소. state 를 발급해 캐시와 HttpOnly 쿠키(g7_social_state, 이 플러그인 경로·SameSite=Lax·10분)에 두고 제공자 로그인 화면으로 302. `return` 은 사이트 내부 경로만(아니면 홈). 제공자를 쓸 수 없으면 /auth/social#error=disabled.


