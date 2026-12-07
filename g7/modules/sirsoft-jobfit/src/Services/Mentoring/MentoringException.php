<?php

namespace Modules\Sirsoft\Jobfit\Services\Mentoring;

use RuntimeException;

/**
 * 멘토링 미팅룸 도메인 예외 — 사유 코드와 HTTP 상태를 함께 들고 다닌다
 *
 * 사유 코드는 messages.mentoring.errors.{reason} 다국어 키가 된다.
 */
class MentoringException extends RuntimeException
{
    public function __construct(
        public readonly string $reason,
        public readonly int $status = 422,
    ) {
        parent::__construct($reason);
    }

    public function getMessageKey(): string
    {
        return 'sirsoft-jobfit::messages.mentoring.errors.'.$this->reason;
    }

    /**
     * @return array<string, string>
     */
    public function getMessageParams(): array
    {
        return [];
    }
}
