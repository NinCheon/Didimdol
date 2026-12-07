<?php

namespace Modules\Sirsoft\Jobfit\Services\Internship\Summary;

use RuntimeException;

/**
 * 공고 내용 정리 실패 — 사유: not_configured · busy · unavailable · refused · invalid
 *
 * refused 는 같은 원문으로 다시 시도해도 같은 결과라 원문이 바뀔 때까지 다시 정리하지 않는다.
 */
class InternshipSummaryException extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
