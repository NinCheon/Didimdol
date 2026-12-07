<?php

namespace Modules\Sirsoft\Jobfit\Services\Didimdol;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * 디딤돌 AI 분석 엔진(didimdol-ai, FastAPI) HTTP 클라이언트
 *
 * 이 모듈은 공고 원문 읽기(/v1/postings/read)만 쓴다. 모든 /v1 요청에 X-Didimdol-Key 헤더를 싣는다.
 * 엔진 오류 응답의 원문(detail)은 사용자에게 보내지 않고 로그에만 남긴다.
 */
class DidimdolEngineClient
{
    public function __construct(
        private DidimdolEngineSettings $settings,
    ) {}

    public function available(): bool
    {
        return $this->settings->configured();
    }

    /**
     * 공고 원문 읽기 — 상세 페이지 본문과 첨부 파일 글자 (POST /v1/postings/read).
     *
     * 엔진이 기관 홈페이지에 직접 요청한다 (robots.txt·요청 간격 준수). 첨부가 많으면 수십 초 걸린다.
     *
     * @return array{url: string, adapter: string, body: string, attachments: list<array<string, mixed>>}
     */
    public function readPosting(string $url, ?string $institute): array
    {
        $body = array_filter(['url' => $url, 'institute' => $institute], fn ($v) => $v !== null);

        return (array) $this->send('/v1/postings/read', fn (PendingRequest $r, string $u) => $r->timeout(300)->post($u, $body))->json();
    }

    /**
     * @param  callable(PendingRequest, string): Response  $call
     */
    private function send(string $path, callable $call): Response
    {
        if (! $this->settings->configured()) {
            throw new DidimdolEngineException('not_configured', 503);
        }

        $request = Http::withHeaders(['X-Didimdol-Key' => $this->settings->apiKey()])->acceptJson()->connectTimeout(3);

        try {
            $response = $call($request, $this->settings->baseUrl().$path);
        } catch (ConnectionException $e) {
            Log::error('[sirsoft-jobfit] 디딤돌 AI 엔진에 연결하지 못했습니다.', ['path' => $path, 'error' => $e->getMessage()]);
            throw new DidimdolEngineException('unavailable', 503);
        }

        if ($response->successful()) {
            return $response;
        }

        $status = $response->status();
        Log::error('[sirsoft-jobfit] 디딤돌 AI 엔진이 요청을 처리하지 못했습니다.', [
            'path' => $path,
            'status' => $status,
            'detail' => mb_substr((string) ($response->json('detail') !== null ? json_encode($response->json('detail'), JSON_UNESCAPED_UNICODE) : $response->body()), 0, 500),
        ]);

        throw match (true) {
            $status === 403 => new DidimdolEngineException('robots', 422),
            $status === 422 => new DidimdolEngineException('invalid', 422),
            default => new DidimdolEngineException('unavailable', 503),
        };
    }
}
