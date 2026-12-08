# 디딤돌 (Didimdol)

정부출연연구기관(정출연) 연구직을 준비하는 이공계 학부생을 위한 서비스입니다.
[그누보드7(G7)](https://github.com/gnuboard/g7) 위에서 동작하는 확장 세 가지와, 공고 원문을 읽는 AI 엔진으로 이루어져 있습니다.

## 주요 기능

| 기능 | 설명 |
|---|---|
| 정출연 채용공고 | 국가과학기술연구회 소관 정부출연연구기관의 채용 게시판과 공공기관 채용정보시스템(잡알리오)에서 매일 공고를 모으고, 학사 이하가 지원할 수 있는 공고를 골라 AI가 항목별로 정리합니다. |
| 정출연 채용 트렌드 | 매일 최근 90일 공고를 집계하고, AI가 흐름·자주 찾는 역량·눈여겨볼 점을 정리해 홈 배너에 크게 보여 줍니다. 숫자는 서버가 계산하고, AI는 문장만 씁니다. |
| 학습 추천 | 내 포트폴리오(CV·GitHub)를 정리한 결과와 그날의 채용 흐름으로 들으면 좋을 강의(Coursera·edX·K-MOOC)와 자격증(Q-Net·데이터자격검정)을 홈 오른쪽에 추천합니다. 링크는 AI가 아니라 서버가 공급처 검색 화면으로 만듭니다. |
| 포트폴리오 정리 | GitHub 주소와 PDF를 AI로 정리해 역량·경험·보완할 점을 보여 주고, 잘 맞는 공고를 추천합니다. 주관적 자기평가 대신 객관적인 자료만 저장합니다. |
| 연구직 인터뷰 | 정출연 연구직 선배들의 인터뷰를 따로 모아 보여 줍니다(`/interviews`). |
| 멘토링 미팅룸 | 멘토링 게시판(`/mentoring`)에 질문을 올리면 미팅룸이 열립니다. 질문한 멘티와 그 질문을 맡은 멘토 두 사람만 언제든 들어가는 3D 상담실에서 채팅합니다. 멘토가 없는 질문은 처음 들어오거나 시간을 제안한 멘토가 맡습니다. 시간 제안은 약속을 남기는 용도라 입장을 막지 않습니다. 머리 위에 닉네임이 뜨고, 브라우저가 만드는 잔잔한 피아노 선율을 켤 수 있습니다. |
| 간편 로그인 | 카카오·구글 계정으로 로그인·가입하고, 마이페이지에서 기존 계정에 연결합니다. |

## 저장소 구성

```text
.
├── g7/                                  G7 에 올리는 확장 (G7 의 같은 경로에 둔다)
│   ├── modules/sirsoft-jobfit/          맞는자리 모듈 — 공고 수집·트렌드·학습 추천·포트폴리오·멘토링 미팅룸 API
│   ├── plugins/sirsoft-social_login/    간편 로그인 플러그인 (카카오·구글)
│   ├── templates/sirsoft-basic/         디딤돌 사용자 템플릿 (화면·미팅룸 3D 엔진·빌드 결과 dist 포함)
│   └── public/favicon.ico               사이트 아이콘
├── engine/                              디딤돌 AI 엔진 (Python FastAPI) — 공고 원문·첨부 읽기
└── deploy/                              설정 예시 (.env 키 · cron · systemd)
```

각 확장의 설계·API·수정 규칙은 그 폴더의 `AGENTS.md`, `README.md`, `docs/` 에 있습니다.

## 요구 사항

- 그누보드7 7.0.11 이상 (PHP 8.2 이상, MySQL 8.0) — 확장은 G7 코어 위에서 동작하며, 이 저장소에는 G7 코어가 들어 있지 않습니다.
- 함께 설치할 G7 기본 확장: `sirsoft-board`(멘토링·공지 게시판), `sirsoft-page`, `sirsoft-ecommerce`, `sirsoft-daum_postcode`
- Python 3.12 (엔진)
- Claude API 키

## 설치

1. G7 을 설치합니다.
2. 이 저장소의 `g7/` 아래 폴더를 G7 의 `_bundled` 폴더로 복사합니다.

   ```bash
   cp -r g7/modules/sirsoft-jobfit        /path/to/g7/modules/_bundled/
   cp -r g7/plugins/sirsoft-social_login  /path/to/g7/plugins/_bundled/
   cp -r g7/templates/sirsoft-basic       /path/to/g7/templates/_bundled/
   cp    g7/public/favicon.ico            /path/to/g7/public/
   ```

3. `deploy/g7.env.example` 의 키를 G7 `.env` 에 더하고 값을 넣습니다.
4. 확장을 설치·활성화합니다. 템플릿은 반드시 `--source=bundled` 로 갱신하세요(기본값은 원본 G7 템플릿을 받아 와 디자인이 바뀝니다).

   ```bash
   php artisan module:install sirsoft-jobfit && php artisan module:activate sirsoft-jobfit
   php artisan plugin:install sirsoft-social_login && php artisan plugin:activate sirsoft-social_login
   php artisan template:install sirsoft-basic && php artisan template:activate sirsoft-basic
   # 이후 갱신
   php artisan module:update sirsoft-jobfit --force --source=bundled
   php artisan template:update sirsoft-basic --force --source=bundled
   ```

5. 엔진을 실행합니다.

   ```bash
   cd engine
   python3.12 -m venv .venv && . .venv/bin/activate
   pip install -r requirements.txt
   cp .env.example .env   # ANTHROPIC_API_KEY, DIDIMDOL_API_KEY 입력 (G7 .env 의 DIDIMDOL_API_KEY 와 같은 값)
   uvicorn didimdol_ai.api:app --host 127.0.0.1 --port 8000
   ```

   서비스로 띄우려면 `deploy/didimdol-engine.service.example` 을 참고하세요.

6. 매일 작업(공고 수집 → 트렌드 분석)을 등록합니다 — `deploy/didimdol-cron.example`.

## 개발

- 템플릿 빌드: `php artisan template:build sirsoft-basic --production` (컴포넌트 번들 + 미팅룸 3D 엔진 번들 `dist/js/meeting-room-engine.iife.js`)
- 테스트: 모듈 `php vendor/bin/phpunit modules/_bundled/sirsoft-jobfit/tests`, 템플릿 `cd templates/_bundled/sirsoft-basic && npm run test:run`
- 엔진 테스트: `cd engine && pytest`

## 공개 저장소에서 뺀 것

- 서버 `.env` 값(API 키·DB 접속 정보 등), 엔진 수집 데이터(`engine/collector_data/`), 서버 주소·도메인(문서와 코드의 사이트 주소는 `your-domain.example` 로 바꿨습니다)
- G7 코어와 디딤돌에서 쓰지 않는 G7 기본 확장
