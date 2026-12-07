<?php

namespace Modules\Sirsoft\Jobfit\Services\Trend;

use RuntimeException;

/**
 * 트렌드 분석·학습 추천 AI 호출 실패 (사유: not_configured · busy · unavailable · refused · invalid)
 */
class TrendAdvisorException extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
