<?php

namespace Modules\Sirsoft\Jobfit\Services\Portfolio;

/**
 * AI 정리 결과의 형태(스키마)와 정규화
 *
 * 구조화 출력으로 형태는 보장되지만, 개수·길이·허용 값은 저장 전에 한 번 더 자른다 —
 * 포트폴리오 내용은 외부 입력이고, 그 안의 문장이 출력에 영향을 줄 수 있다.
 */
final class PortfolioSummary
{
    /** 자기상태표·공고와 같은 분야 어휘 */
    public const FIELDS = ['mech', 'elec', 'chem', 'it', 'ai', 'material', 'energy', 'infra'];

    public const SKILL_CATEGORIES = ['language', 'tool', 'method', 'domain', 'soft'];

    public const SOURCES = ['github', 'pdf'];

    /**
     * 구조화 출력용 JSON 스키마.
     *
     * @return array<string, mixed>
     */
    public static function schema(): array
    {
        $string = ['type' => 'string'];
        $strings = ['type' => 'array', 'items' => $string];

        return [
            'type' => 'object',
            'properties' => [
                'headline' => ['type' => 'string', 'description' => '이 사람을 한 줄로 소개 (40자 안팎)'],
                'summary' => ['type' => 'string', 'description' => '포트폴리오 전체 요약 3~5문장'],
                'fields' => ['type' => 'array', 'items' => ['type' => 'string', 'enum' => self::FIELDS], 'description' => '관련 연구 분야 (근거가 있는 것만, 최대 3개)'],
                'skills' => ['type' => 'array', 'items' => [
                    'type' => 'object',
                    'properties' => [
                        'name' => $string,
                        'category' => ['type' => 'string', 'enum' => self::SKILL_CATEGORIES],
                        'evidence' => ['type' => 'string', 'description' => '자료에서 확인한 근거 한 줄'],
                    ],
                    'required' => ['name', 'category', 'evidence'],
                    'additionalProperties' => false,
                ]],
                'experiences' => ['type' => 'array', 'items' => [
                    'type' => 'object',
                    'properties' => [
                        'title' => $string,
                        'role' => ['type' => 'string', 'description' => '맡은 역할 (모르면 빈 문자열)'],
                        'period' => ['type' => 'string', 'description' => '기간 (모르면 빈 문자열)'],
                        'description' => ['type' => 'string', 'description' => '무엇을 했고 어떤 결과가 있었는지 1~2문장'],
                        'source' => ['type' => 'string', 'enum' => self::SOURCES],
                    ],
                    'required' => ['title', 'role', 'period', 'description', 'source'],
                    'additionalProperties' => false,
                ]],
                'strengths' => $strings + ['description' => '연구직 관점의 강점 2~4개'],
                'keywords' => $strings + ['description' => '공고 제목과 맞춰 볼 짧은 검색어 5~12개 (한국어·영어 섞어도 됨)'],
                'next_steps' => $strings + ['description' => '연구 인턴을 준비하며 보완하면 좋을 점 2~3개'],
            ],
            'required' => ['headline', 'summary', 'fields', 'skills', 'experiences', 'strengths', 'keywords', 'next_steps'],
            'additionalProperties' => false,
        ];
    }

    /**
     * 개수·길이·허용 값을 맞춥니다.
     *
     * @param  array<string, mixed>  $raw  AI 결과
     * @return array<string, mixed> 저장할 결과
     */
    public static function normalize(array $raw): array
    {
        $text = fn ($v, int $max): string => mb_substr(trim(is_string($v) ? $v : ''), 0, $max);
        $list = fn ($v, int $count, int $max): array => array_values(array_slice(array_filter(array_map(fn ($s) => $text($s, $max), is_array($v) ? $v : []), fn ($s) => $s !== ''), 0, $count));

        $fields = array_values(array_unique(array_intersect(is_array($raw['fields'] ?? null) ? $raw['fields'] : [], self::FIELDS)));

        $skills = [];
        foreach (is_array($raw['skills'] ?? null) ? $raw['skills'] : [] as $s) {
            if (! is_array($s) || $text($s['name'] ?? '', 60) === '') {
                continue;
            }
            $skills[] = [
                'name' => $text($s['name'], 60),
                'category' => in_array($s['category'] ?? '', self::SKILL_CATEGORIES, true) ? $s['category'] : 'domain',
                'evidence' => $text($s['evidence'] ?? '', 200),
            ];
            if (count($skills) >= 20) {
                break;
            }
        }

        $experiences = [];
        foreach (is_array($raw['experiences'] ?? null) ? $raw['experiences'] : [] as $e) {
            if (! is_array($e) || $text($e['title'] ?? '', 120) === '') {
                continue;
            }
            $experiences[] = [
                'title' => $text($e['title'], 120),
                'role' => $text($e['role'] ?? '', 80),
                'period' => $text($e['period'] ?? '', 60),
                'description' => $text($e['description'] ?? '', 400),
                'source' => in_array($e['source'] ?? '', self::SOURCES, true) ? $e['source'] : 'pdf',
            ];
            if (count($experiences) >= 10) {
                break;
            }
        }

        return [
            'headline' => $text($raw['headline'] ?? '', 120),
            'summary' => $text($raw['summary'] ?? '', 1200),
            'fields' => array_slice($fields, 0, 3),
            'skills' => $skills,
            'experiences' => $experiences,
            'strengths' => $list($raw['strengths'] ?? [], 5, 200),
            'keywords' => $list($raw['keywords'] ?? [], 15, 40),
            'next_steps' => $list($raw['next_steps'] ?? [], 4, 200),
        ];
    }
}
