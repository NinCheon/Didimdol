<?php

namespace Modules\Sirsoft\Jobfit\Services\Didimdol;

use RuntimeException;

/**
 * 디딤돌 AI 엔진 호출 실패 — 사유 코드로 화면 문구를 고른다 (엔진 원문은 로그에만 남긴다)
 *
 * 코드: not_configured(연결 설정 없음) · unavailable(엔진 응답 없음) ·
 *      invalid(엔진이 입력을 거절) · robots(기관이 자동 수집을 막음)
 */
class DidimdolEngineException extends RuntimeException
{
    public function __construct(
        public readonly string $reason,
        public readonly int $status = 503,
    ) {
        parent::__construct($reason);
    }

    public function getMessageKey(): string
    {
        return 'sirsoft-jobfit::messages.didimdol.errors.'.$this->reason;
    }

    /**
     * @return array<string, mixed>
     */
    public function getMessageParams(): array
    {
        return [];
    }
}
