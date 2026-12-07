<?php

namespace Modules\Sirsoft\Jobfit\Services\Didimdol;

use Dotenv\Dotenv;
use Throwable;

/**
 * 디딤돌 AI 분석 엔진 연결 설정
 *
 * 엔진 주소(DIDIMDOL_ENGINE_URL)와 공유 키(DIDIMDOL_API_KEY)는 비밀값이라 관리자 화면·DB 가 아니라 서버 .env 에만 둔다.
 * 키는 서버 → 엔진 요청에만 실리고 브라우저로 나가지 않는다.
 * config:cache 가 걸린 서버에서는 env() 가 null 이므로 .env 파일을 직접 읽는다 (PortfolioSettings 와 같은 방식).
 */
class DidimdolEngineSettings
{
    /** @var array<string, string>|null */
    private ?array $envFile = null;

    public function baseUrl(): string
    {
        $url = rtrim($this->env('DIDIMDOL_ENGINE_URL'), '/');

        // 엔진은 같은 서버(또는 내부망)에서만 돈다 — http(s) 주소만 받는다
        return preg_match('#^https?://[^\s/]+(:\d+)?(/[^\s]*)?$#', $url) === 1 ? $url : '';
    }

    public function apiKey(): string
    {
        return $this->env('DIDIMDOL_API_KEY');
    }

    public function configured(): bool
    {
        return $this->baseUrl() !== '' && $this->apiKey() !== '';
    }

    private function env(string $key): string
    {
        $process = getenv($key);
        if (is_string($process) && trim($process) !== '') {
            return trim($process);
        }

        if ($this->envFile === null) {
            $this->envFile = [];
            try {
                $path = base_path('.env');
                if (is_readable($path)) {
                    $this->envFile = Dotenv::parse((string) file_get_contents($path));
                }
            } catch (Throwable) {
                $this->envFile = [];
            }
        }

        return trim((string) ($this->envFile[$key] ?? ''));
    }
}
