<?php

namespace Modules\Sirsoft\Jobfit\Services\Portfolio;

use RuntimeException;

/**
 * 포트폴리오 정리 실패 — 사유 코드로 화면 문구를 고른다 (원문 메시지는 로그에만 남긴다)
 *
 * 코드: not_configured(키 미설정) · github_not_found · github_unavailable · github_empty ·
 *      pdf_unreadable · ai_busy · ai_unavailable · ai_refused · ai_invalid
 */
class PortfolioException extends RuntimeException
{
    public function __construct(
        public readonly string $reason,
        public readonly int $status = 422,
    ) {
        parent::__construct($reason);
    }

    public function getMessageKey(): string
    {
        return 'sirsoft-jobfit::messages.portfolio.errors.'.$this->reason;
    }

    /**
     * @return array<string, mixed>
     */
    public function getMessageParams(): array
    {
        return [];
    }
}
