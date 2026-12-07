<?php

namespace Modules\Sirsoft\Jobfit\Services\Trend;

/**
 * 학습 추천의 바로가기 주소 — AI 가 주소를 만들지 않게, 공급처와 검색어로 서버가 만든다
 *
 * 생성형 모델이 쓴 주소는 없는 페이지일 수 있다. 그래서 AI 는 공급처(아래 목록 중 하나)와 검색어만 고르고,
 * 화면에 걸리는 주소는 언제나 그 공급처의 검색 화면이다.
 */
final class LearningLinks
{
    /** 공급처 → [이름, 검색 주소 틀({q} 자리에 검색어)] */
    public const PROVIDERS = [
        'coursera' => ['name' => 'Coursera', 'url' => 'https://www.coursera.org/search?query={q}'],
        'edx' => ['name' => 'edX', 'url' => 'https://www.edx.org/search?q={q}'],
        'kmooc' => ['name' => 'K-MOOC', 'url' => 'https://www.kmooc.kr/view/search/?search={q}'],
        'qnet' => ['name' => 'Q-Net', 'url' => 'https://www.q-net.or.kr/crf005.do?id=crf00501&gSite=Q&gId='],
        'dataq' => ['name' => '데이터자격검정', 'url' => 'https://www.dataq.or.kr/www/main.do'],
    ];

    public const TYPES = ['course', 'certificate'];

    /**
     * @return list<string>
     */
    public static function providers(): array
    {
        return array_keys(self::PROVIDERS);
    }

    public static function url(string $provider, string $query): ?string
    {
        $def = self::PROVIDERS[$provider] ?? null;
        if ($def === null) {
            return null;
        }

        return str_replace('{q}', rawurlencode(trim($query)), $def['url']);
    }

    public static function name(string $provider): string
    {
        return self::PROVIDERS[$provider]['name'] ?? $provider;
    }

    /**
     * AI 가 고른 추천 목록을 정리하고 주소를 붙입니다 (모르는 공급처·빈 항목은 버린다).
     *
     * @param  mixed  $items  AI 출력의 learning 배열
     * @return list<array{type: string, title: string, provider: string, provider_name: string, query: string, reason: string, url: string}>
     */
    public static function normalize(mixed $items, int $limit = 4): array
    {
        $out = [];
        foreach (is_array($items) ? $items : [] as $item) {
            if (! is_array($item)) {
                continue;
            }
            $provider = (string) ($item['provider'] ?? '');
            $title = self::clip($item['title'] ?? '', 60);
            $query = self::clip($item['query'] ?? $title, 60);
            $url = self::url($provider, $query);
            if ($title === '' || $url === null) {
                continue;
            }
            $type = in_array($item['type'] ?? '', self::TYPES, true) ? (string) $item['type'] : 'course';
            $out[] = [
                'type' => $type,
                'title' => $title,
                'provider' => $provider,
                'provider_name' => self::name($provider),
                'query' => $query,
                'reason' => self::clip($item['reason'] ?? '', 120),
                'url' => $url,
            ];
            if (count($out) >= $limit) {
                break;
            }
        }

        return $out;
    }

    private static function clip(mixed $value, int $max): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace('/[\p{Cc}\p{Cf}]+/u', ' ', (string) $value)));

        return mb_substr($text, 0, $max);
    }
}
