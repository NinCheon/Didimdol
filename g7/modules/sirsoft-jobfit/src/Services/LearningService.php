<?php

namespace Modules\Sirsoft\Jobfit\Services;

use App\Contracts\Extension\CacheInterface;
use Illuminate\Support\Facades\Log;
use Modules\Sirsoft\Jobfit\Models\JobfitTrendReport;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitPortfolioRepositoryInterface;
use Modules\Sirsoft\Jobfit\Repositories\Contracts\JobfitProfileRepositoryInterface;
use Modules\Sirsoft\Jobfit\Services\Trend\LearningLinks;
use Modules\Sirsoft\Jobfit\Services\Trend\TrendAdvisorException;
use Modules\Sirsoft\Jobfit\Services\Trend\TrendAdvisorInterface;

/**
 * 들으면 좋을 강의·자격증 추천 — 객관적 자료(CV·포트폴리오 정리 결과) + 오늘의 정출연 채용 흐름
 *
 * - 포트폴리오를 정리한 회원: Claude 가 그 회원의 분야·역량·보완점과 트렌드를 보고 3~4개를 고른다 (personal)
 * - 포트폴리오가 없거나 비회원·AI 실패: 그날 트렌드 분석이 고른 「누구에게나 맞는 추천」 (general)
 *
 * 개인 추천은 「트렌드 날짜 + 포트폴리오 정리 시각」 이 같으면 하루 동안 모듈 캐시에 둔다 — 화면을 열 때마다 비용이 들지 않게.
 * 주관적 자기평가(직무검사·자기상태표)는 쓰지 않는다.
 */
class LearningService
{
    /** 개인 추천을 캐시에 두는 시간(초) */
    public const CACHE_TTL = 86400;

    /** AI 가 실패했을 때 다시 시도하기까지 기다리는 시간(초) */
    public const FAILURE_TTL = 3600;

    public function __construct(
        private JobfitPortfolioRepositoryInterface $portfolios,
        private JobfitProfileRepositoryInterface $profiles,
        private TrendService $trends,
        private TrendAdvisorInterface $advisor,
        private CacheInterface $cache,
    ) {}

    /**
     * 누구에게나 맞는 추천 (그날 트렌드 분석이 고른 것).
     *
     * @return array{source: string, items: list<array<string, mixed>>, trend_date: string|null, has_portfolio: bool}
     */
    public function general(?JobfitTrendReport $trend = null): array
    {
        $trend ??= $this->trends->latest();
        $items = is_array($trend?->analysis['learning'] ?? null) ? $trend->analysis['learning'] : [];

        return [
            'source' => $items !== [] ? 'general' : 'none',
            'items' => array_values($items),
            'trend_date' => $trend?->report_date?->toDateString(),
            'has_portfolio' => false,
        ];
    }

    /**
     * 이 회원에게 맞는 추천.
     *
     * @return array{source: string, items: list<array<string, mixed>>, trend_date: string|null, has_portfolio: bool}
     */
    public function forUser(int $userId): array
    {
        $trend = $this->trends->latest();
        $portfolio = $this->portfolios->findByUserId($userId);
        $summary = is_array($portfolio?->summary) ? $portfolio->summary : null;
        if ($summary === null || $trend === null) {
            return ['has_portfolio' => $summary !== null] + $this->general($trend);
        }

        $key = 'learning.u'.$userId.'.'.md5($trend->report_date->toDateString().'|'.($portfolio->analyzed_at?->getTimestamp() ?? 0));
        $cached = $this->cache->get($key);
        if (is_array($cached) && isset($cached['items'])) {
            return $cached;
        }
        if ($cached === 'failed' || ! $this->advisor->available()) {
            return ['has_portfolio' => true] + $this->general($trend);
        }

        try {
            $data = $this->advisor->recommend($this->profileInput($userId, $summary), $this->trendInput($trend));
            $items = LearningLinks::normalize($data['learning'] ?? []);
        } catch (TrendAdvisorException $e) {
            Log::error('맞춤 학습 추천 실패 — 공통 추천을 보여 줍니다', ['user_id' => $userId, 'reason' => $e->reason]);
            $this->cache->put($key, 'failed', self::FAILURE_TTL);

            return ['has_portfolio' => true] + $this->general($trend);
        }
        if ($items === []) {
            return ['has_portfolio' => true] + $this->general($trend);
        }

        $result = [
            'source' => 'personal',
            'items' => $items,
            'trend_date' => $trend->report_date->toDateString(),
            'has_portfolio' => true,
        ];
        $this->cache->put($key, $result, self::CACHE_TTL);

        return $result;
    }

    /**
     * AI 에 보낼 회원 자료 — 포트폴리오 정리 결과 중 객관적 항목만 (이름·연락처·본문 원문은 보내지 않는다).
     *
     * @param  array<string, mixed>  $summary
     * @return array<string, mixed>
     */
    public function profileInput(int $userId, array $summary): array
    {
        $profile = $this->profiles->findByUserId($userId);
        $names = fn (mixed $list, string $field, int $limit) => array_slice(array_values(array_filter(array_map(
            fn ($x) => is_array($x) ? mb_substr(trim((string) ($x[$field] ?? '')), 0, 60) : '',
            is_array($list) ? $list : []
        ))), 0, $limit);
        $strings = fn (mixed $list, int $limit) => array_slice(array_values(array_filter(array_map(
            fn ($x) => is_string($x) ? mb_substr(trim($x), 0, 80) : '',
            is_array($list) ? $list : []
        ))), 0, $limit);

        return [
            'fields' => $strings($summary['fields'] ?? [], 3),
            'interest_fields' => $strings($profile?->interest_fields ?? [], 5),
            'skills' => $names($summary['skills'] ?? [], 'name', 15),
            'experiences' => $names($summary['experiences'] ?? [], 'title', 6),
            'strengths' => $strings($summary['strengths'] ?? [], 4),
            'to_improve' => $strings($summary['next_steps'] ?? [], 3),
        ];
    }

    /**
     * AI 에 보낼 트렌드 — 집계 일부와 분석.
     *
     * @return array<string, mixed>
     */
    public function trendInput(JobfitTrendReport $trend): array
    {
        $stats = $trend->stats ?? [];
        $analysis = $trend->analysis ?? [];

        return [
            'as_of' => $trend->report_date->toDateString(),
            'top_fields' => $stats['top_fields'] ?? [],
            'by_category' => $stats['by_category'] ?? [],
            'momentum' => $stats['momentum'] ?? null,
            'hot_skills' => $analysis['hot_skills'] ?? [],
            'insights' => array_map(fn ($i) => is_array($i) ? ($i['title'] ?? '') : '', $analysis['insights'] ?? []),
            'field_notes' => $analysis['field_notes'] ?? [],
        ];
    }
}
