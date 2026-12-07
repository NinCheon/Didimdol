<?php

namespace Modules\Sirsoft\Jobfit\Services\Trend;

use Modules\Sirsoft\Jobfit\Services\Portfolio\PortfolioSummary;

/**
 * AI 트렌드 분석·학습 추천의 형태(스키마)와 정규화
 *
 * 구조화 출력으로 형태는 보장되지만 개수·길이는 저장 전에 한 번 더 자른다 — 공고 원문이 출력에 섞여 들 수 있다.
 */
final class TrendAnalysis
{
    /**
     * @return array<string, mixed>
     */
    public static function learningItemSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'type' => ['type' => 'string', 'enum' => LearningLinks::TYPES, 'description' => 'course 강의 · certificate 자격증'],
                'title' => ['type' => 'string', 'description' => '강의·자격증 이름 (실제로 있는 것, 40자 안팎)'],
                'provider' => ['type' => 'string', 'enum' => LearningLinks::providers(), 'description' => 'coursera·edx·kmooc 는 강의, qnet(국가기술자격)·dataq(ADsP·SQLD 등 데이터 자격) 는 자격증'],
                'query' => ['type' => 'string', 'description' => '그 공급처에서 찾을 검색어 (강의는 영어 검색어가 잘 찾힌다)'],
                'reason' => ['type' => 'string', 'description' => '왜 이것을 추천하는지 한 문장 (근거가 된 공고 흐름·보완점)'],
            ],
            'required' => ['type', 'title', 'provider', 'query', 'reason'],
            'additionalProperties' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function schema(): array
    {
        $string = ['type' => 'string'];

        return [
            'type' => 'object',
            'properties' => [
                'headline' => ['type' => 'string', 'description' => '오늘의 정출연 채용 흐름 한 줄 (35자 안팎, 숫자 하나를 넣으면 좋다)'],
                'summary' => ['type' => 'string', 'description' => '흐름 요약 2~3문장'],
                'insights' => ['type' => 'array', 'items' => [
                    'type' => 'object',
                    'properties' => ['title' => $string, 'detail' => $string],
                    'required' => ['title', 'detail'],
                    'additionalProperties' => false,
                ], 'description' => '눈여겨볼 점 3개 (제목 15자 안팎 · 설명 1문장)'],
                'hot_skills' => ['type' => 'array', 'items' => $string, 'description' => '공고에서 자주 요구한 역량·도구 5~8개 (짧은 명사)'],
                'field_notes' => ['type' => 'array', 'items' => [
                    'type' => 'object',
                    'properties' => ['field' => ['type' => 'string', 'enum' => PortfolioSummary::FIELDS], 'note' => $string],
                    'required' => ['field', 'note'],
                    'additionalProperties' => false,
                ], 'description' => '공고가 많은 분야 2~3개의 짧은 메모'],
                'learning' => ['type' => 'array', 'items' => self::learningItemSchema(), 'description' => '누구에게나 도움이 될 강의·자격증 4개 (강의와 자격증을 섞는다)'],
            ],
            'required' => ['headline', 'summary', 'insights', 'hot_skills', 'field_notes', 'learning'],
            'additionalProperties' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function recommendSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'learning' => ['type' => 'array', 'items' => self::learningItemSchema(), 'description' => '이 사람에게 맞는 강의·자격증 3~4개'],
            ],
            'required' => ['learning'],
            'additionalProperties' => false,
        ];
    }

    /**
     * AI 분석 결과를 정리합니다.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalize(array $data): array
    {
        $insights = [];
        foreach (array_slice(is_array($data['insights'] ?? null) ? $data['insights'] : [], 0, 3) as $i) {
            if (is_array($i) && trim((string) ($i['title'] ?? '')) !== '') {
                $insights[] = ['title' => self::clip($i['title'], 30), 'detail' => self::clip($i['detail'] ?? '', 160)];
            }
        }
        $notes = [];
        foreach (array_slice(is_array($data['field_notes'] ?? null) ? $data['field_notes'] : [], 0, 3) as $n) {
            if (is_array($n) && in_array($n['field'] ?? '', PortfolioSummary::FIELDS, true)) {
                $notes[] = ['field' => (string) $n['field'], 'note' => self::clip($n['note'] ?? '', 120)];
            }
        }
        $skills = [];
        foreach (is_array($data['hot_skills'] ?? null) ? $data['hot_skills'] : [] as $s) {
            $s = self::clip($s, 30);
            if ($s !== '' && ! in_array($s, $skills, true)) {
                $skills[] = $s;
            }
            if (count($skills) >= 8) {
                break;
            }
        }

        return [
            'headline' => self::clip($data['headline'] ?? '', 60),
            'summary' => self::clip($data['summary'] ?? '', 400),
            'insights' => $insights,
            'hot_skills' => $skills,
            'field_notes' => $notes,
            'learning' => LearningLinks::normalize($data['learning'] ?? []),
        ];
    }

    private static function clip(mixed $value, int $max): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace('/[\p{Cc}\p{Cf}]+/u', ' ', (string) $value)));

        return mb_substr($text, 0, $max);
    }
}
