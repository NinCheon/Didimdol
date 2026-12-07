<?php

namespace Modules\Sirsoft\Jobfit\DTO;

use Carbon\CarbonImmutable;

/**
 * 수집원 목록에서 읽은 공고 한 건 (불변 Value Object)
 */
final readonly class InternshipCandidate
{
    /**
     * @param  string  $source  수집원 키 (예: nst)
     * @param  string  $sourceKey  수집원 안의 공고 식별자
     * @param  string  $instituteName  기관명 (수집원 표기)
     * @param  string  $title  공고 제목
     * @param  CarbonImmutable  $postedOn  게시일
     * @param  string  $sourceUrl  수집원 공고 주소
     */
    public function __construct(
        public string $source,
        public string $sourceKey,
        public string $instituteName,
        public string $title,
        public CarbonImmutable $postedOn,
        public string $sourceUrl,
    ) {}
}
