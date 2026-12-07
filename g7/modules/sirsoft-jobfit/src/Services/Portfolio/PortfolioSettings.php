<?php

namespace Modules\Sirsoft\Jobfit\Services\Portfolio;

use Dotenv\Dotenv;
use Throwable;

/**
 * 포트폴리오 AI 정리 설정
 *
 * API 키는 비밀값이라 관리자 화면·DB 가 아니라 서버 .env 에만 둔다(JOBFIT_ANTHROPIC_API_KEY).
 * config:cache 가 걸린 서버에서는 env() 가 null 이므로 .env 파일을 직접 읽는다
 * (간편 로그인 플러그인의 키 읽기와 같은 방식). 프로세스 환경변수가 있으면 그것을 먼저 쓴다.
 */
class PortfolioSettings
{
    /** 기본 모델 — .env 의 JOBFIT_PORTFOLIO_MODEL 로 바꿀 수 있다 */
    public const DEFAULT_MODEL = 'claude-opus-5-5';

    /** 서버측 거절(refusal) 시 다른 모델로 이어 받는 기능을 쓸 수 있는 모델 */
    private const FALLBACK_MODELS = ['claude-opus-5-5', 'claude-opus-5', 'claude-fable-5-1', 'claude-sonnet-5-5'];

    /** @var array<string, string>|null */
    private ?array $envFile = null;

    public function apiKey(): string
    {
        return $this->env('JOBFIT_ANTHROPIC_API_KEY');
    }

    public function configured(): bool
    {
        return $this->apiKey() !== '';
    }

    public function model(): string
    {
        $model = $this->env('JOBFIT_PORTFOLIO_MODEL');

        return preg_match('/^claude-[a-z0-9.-]{3,50}$/', $model) === 1 ? $model : self::DEFAULT_MODEL;
    }

    public function supportsFallback(): bool
    {
        return in_array($this->model(), self::FALLBACK_MODELS, true);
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
