<?php

namespace Modules\Sirsoft\Jobfit\Services\Trend;

/**
 * 트렌드 문장과 학습 추천을 쓰는 AI (숫자는 TrendStatsBuilder 가 만들고, AI 는 그 숫자를 읽어 문장만 쓴다)
 */
interface TrendAdvisorInterface
{
    public function available(): bool;

    public function model(): string;

    /**
     * 집계와 공고 요약으로 오늘의 채용 흐름을 정리합니다.
     *
     * @param  array<string, mixed>  $stats  TrendStatsBuilder::build() 결과
     * @param  list<array<string, mixed>>  $digests  최근 공고 요약 (기관·구분·분야·제목·요건 일부)
     * @return array<string, mixed> TrendAnalysis::schema() 형태
     *
     * @throws TrendAdvisorException
     */
    public function analyze(array $stats, array $digests): array;

    /**
     * 한 회원의 객관적 자료(포트폴리오 정리 결과)와 오늘의 흐름으로 들으면 좋을 강의·자격증을 고릅니다.
     *
     * @param  array<string, mixed>  $profile  포트폴리오 정리 결과(분야·역량·경험·보완점)와 관심 분야
     * @param  array<string, mixed>  $trend  최근 트렌드 (집계 일부 + 분석)
     * @return array{learning: list<array<string, mixed>>}
     *
     * @throws TrendAdvisorException
     */
    public function recommend(array $profile, array $trend): array;
}
