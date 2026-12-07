<?php

namespace Modules\Sirsoft\Jobfit\Services\Internship\Summary;

/**
 * 공고 내용 AI 정리 결과의 형태(스키마)와 정규화
 *
 * 구조화 출력으로 형태는 보장되지만, 공고 원문은 기관 홈페이지에서 온 외부 입력이다 —
 * 저장 전에 태그를 지우고 개수·길이를 한 번 더 자른다.
 */
final class InternshipSummary
{
    /** 문장 하나의 글자 수 상한 */
    private const MAX_TEXT = 1500;

    /** 목록 하나의 항목 수 상한 */
    private const MAX_ITEMS = 60;

    /** 모집 분야 수 상한 (연수제안서 모음처럼 분야가 수십 개인 공고가 있다) */
    private const MAX_POSITIONS = 120;

    /** 근무지(본원·분원 등) 묶음 수 상한 */
    private const MAX_GROUPS = 12;

    /** 한눈에 보기 칸 수 상한 */
    private const MAX_HIGHLIGHTS = 8;

    /** 내용이 없다는 뜻의 자리 채움 값 — 빈 항목으로 본다 */
    private const PLACEHOLDERS = ['없음', '해당 없음', '해당없음', '해당 사항 없음', '해당사항 없음', '미정', '-', '—', 'n/a', 'na', 'none', '해당무'];

    /** 목록(문자열 배열) 키 */
    public const LIST_KEYS = ['eligibility', 'preferred', 'benefits', 'process', 'documents', 'how_to_apply', 'contact', 'notes'];

    /** 이름·값 쌍 목록 키 */
    public const PAIR_KEYS = ['conditions', 'schedule'];

    /** 모집 분야 안의 목록 키 */
    public const POSITION_LIST_KEYS = ['duties', 'requirements', 'preferred', 'majors', 'notes'];

    /** 모집 분야 안의 한 줄 값 키 */
    public const POSITION_TEXT_KEYS = ['name', 'summary', 'headcount', 'department', 'location', 'period', 'pay'];

    /**
     * 구조화 출력용 JSON 스키마.
     *
     * @return array<string, mixed>
     */
    public static function schema(): array
    {
        $string = ['type' => 'string'];
        $strings = fn (string $d) => ['type' => 'array', 'items' => $string, 'description' => $d];
        $pairs = fn (string $d) => ['type' => 'array', 'description' => $d, 'items' => [
            'type' => 'object',
            'properties' => ['label' => $string, 'value' => $string],
            'required' => ['label', 'value'],
            'additionalProperties' => false,
        ]];

        return [
            'type' => 'object',
            'properties' => [
                'overview' => ['type' => 'string', 'description' => '이 공고가 무엇인지 2~3문장 (어느 기관이 어떤 신분·분야로 몇 명을 뽑는지)'],
                'groups' => ['type' => 'array', 'description' => '모집 분야 묶음. 근무지(본원·분원·캠퍼스·센터)가 나뉘면 근무지마다 하나, 근무지가 하나면 직군(연구직·기술직·행정직 등)으로, 그것도 아니면 묶음 하나(name 은 빈 문자열). 원문에 있는 분야는 하나도 빼지 않는다', 'items' => [
                    'type' => 'object',
                    'properties' => [
                        'name' => ['type' => 'string', 'description' => '묶음 이름 (예: 본원(대전), 정읍 분원, 연구직). 묶음이 하나뿐이면 빈 문자열'],
                        'location' => ['type' => 'string', 'description' => '이 묶음의 근무지 주소·지역 (모르면 빈 문자열)'],
                        'summary' => ['type' => 'string', 'description' => '이 묶음을 한 줄로 (예: 원자력 안전·재료 분야 12개, 13명)'],
                        'positions' => ['type' => 'array', 'description' => '이 묶음의 모집 분야(과제·직무)마다 하나', 'items' => [
                            'type' => 'object',
                            'properties' => [
                                'name' => ['type' => 'string', 'description' => '분야·과제·직무 이름'],
                                'summary' => ['type' => 'string', 'description' => '무슨 일을 하는 자리인지 한 문장 (40자 안팎)'],
                                'headcount' => ['type' => 'string', 'description' => '모집 인원 (모르면 빈 문자열)'],
                                'department' => ['type' => 'string', 'description' => '활용 부서·연구실 (모르면 빈 문자열)'],
                                'location' => ['type' => 'string', 'description' => '근무지 (묶음과 다를 때만, 아니면 빈 문자열)'],
                                'period' => ['type' => 'string', 'description' => '근무·연수 기간 (분야마다 다를 때만, 아니면 빈 문자열)'],
                                'pay' => ['type' => 'string', 'description' => '보수 (분야마다 다를 때만, 아니면 빈 문자열)'],
                                'duties' => $strings('하는 일·연수 내용'),
                                'requirements' => $strings('이 분야의 자격 요건 (학력·전공·필요 지식 등)'),
                                'preferred' => $strings('이 분야의 우대 사항'),
                                'majors' => $strings('관련 전공'),
                                'notes' => $strings('그 밖에 이 분야에만 해당하는 내용 (참여 과제·NCS 분류 등)'),
                            ],
                            'required' => ['name', 'summary', 'headcount', 'department', 'location', 'period', 'pay', 'duties', 'requirements', 'preferred', 'majors', 'notes'],
                            'additionalProperties' => false,
                        ]],
                    ],
                    'required' => ['name', 'location', 'summary', 'positions'],
                    'additionalProperties' => false,
                ]],
                'highlights' => $pairs('지원자가 가장 먼저 알아야 할 핵심 4~6개 (모집 인원·학력·근무 기간·근무지·보수·마감 등). label 은 4~6자, value 는 20자 안팎으로 짧게'),
                'education' => ['type' => 'string', 'description' => '학력 요건을 한 줄로 (예: 학사 학위 소지자 또는 졸업예정자). 원문에 없으면 빈 문자열'],
                'apply_start' => ['type' => 'string', 'description' => '접수 시작일 YYYY-MM-DD (원문에 없으면 빈 문자열)'],
                'apply_end' => ['type' => 'string', 'description' => '접수 마감일 YYYY-MM-DD (원문에 없으면 빈 문자열)'],
                'apply_end_text' => ['type' => 'string', 'description' => '마감 일시를 원문 그대로 (예: 2026. 8. 14.(금) 18:00까지). 없으면 빈 문자열'],
                'eligibility' => $strings('모든 분야에 공통인 지원 자격·결격 사유'),
                'preferred' => $strings('모든 분야에 공통인 우대 사항·가점'),
                'conditions' => $pairs('공통 근무 조건 (신분, 근무 기간, 근무지, 근무 시간, 보수 등) — label 은 짧은 이름'),
                'benefits' => $strings('복리후생·처우'),
                'schedule' => $pairs('일정 (접수 기간, 서류 발표, 면접, 최종 발표, 임용 예정일 등) — 원문에 적힌 날짜·시각 그대로'),
                'process' => $strings('전형 절차 단계를 순서대로 (각 단계의 방법·기준 포함)'),
                'documents' => $strings('제출 서류'),
                'how_to_apply' => $strings('지원 방법 (접수처·접수 방식·주의할 점)'),
                'contact' => $strings('문의처 (부서·전화·이메일)'),
                'notes' => $strings('그 밖의 유의 사항'),
            ],
            'required' => ['overview', 'groups', 'highlights', 'education', 'apply_start', 'apply_end', 'apply_end_text', 'eligibility', 'preferred', 'conditions', 'benefits', 'schedule', 'process', 'documents', 'how_to_apply', 'contact', 'notes'],
            'additionalProperties' => false,
        ];
    }

    /**
     * 저장할 형태로 다듬습니다. 빈 항목은 지운다.
     *
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    public static function normalize(array $raw): array
    {
        $out = ['overview' => self::text($raw['overview'] ?? '')];

        // 예전 형태(groups 없이 positions 만)는 묶음 하나로 감싼다
        $rawGroups = isset($raw['groups']) ? self::arr($raw['groups']) : [['name' => '', 'location' => '', 'summary' => '', 'positions' => $raw['positions'] ?? []]];
        $groups = [];
        $left = self::MAX_POSITIONS;
        foreach (array_slice($rawGroups, 0, self::MAX_GROUPS) as $g) {
            if (! is_array($g) || $left <= 0) {
                continue;
            }
            $positions = [];
            foreach (array_slice(self::arr($g['positions'] ?? []), 0, $left) as $p) {
                if (! is_array($p)) {
                    continue;
                }
                $position = [];
                foreach (self::POSITION_TEXT_KEYS as $k) {
                    $position[$k] = self::text($p[$k] ?? '', 300);
                }
                foreach (self::POSITION_LIST_KEYS as $k) {
                    $position[$k] = self::list($p[$k] ?? []);
                }
                if ($position['name'] === '' && $position['duties'] === [] && $position['requirements'] === []) {
                    continue;
                }
                $positions[] = $position;
            }
            if ($positions === []) {
                continue;
            }
            $left -= count($positions);
            $groups[] = [
                'name' => self::text($g['name'] ?? '', 100),
                'location' => self::text($g['location'] ?? '', 200),
                'summary' => self::text($g['summary'] ?? '', 300),
                'positions' => $positions,
            ];
        }
        // 묶음이 하나뿐이면 이름이 있어도 버튼을 만들 필요가 없다 — 화면은 groups 가 2개 이상일 때만 묶음 버튼을 그린다
        $out['groups'] = $groups;
        $out['position_count'] = array_sum(array_map(fn (array $g) => count($g['positions']), $groups));

        $out['highlights'] = self::pairs($raw['highlights'] ?? [], self::MAX_HIGHLIGHTS, 60, 120);
        $out['education'] = self::text($raw['education'] ?? '', 300);
        [$out['apply_start'], $out['apply_end']] = self::period($raw['apply_start'] ?? '', $raw['apply_end'] ?? '');
        $out['apply_end_text'] = self::text($raw['apply_end_text'] ?? '', 200);

        foreach (self::LIST_KEYS as $k) {
            $out[$k] = self::list($raw[$k] ?? []);
        }
        foreach (self::PAIR_KEYS as $k) {
            $out[$k] = self::pairs($raw[$k] ?? [], self::MAX_ITEMS, 100, self::MAX_TEXT);
        }

        return $out;
    }

    /**
     * 정리 결과에 보여 줄 내용이 있는지.
     *
     * @param  array<string, mixed>  $summary  normalize 결과
     */
    public static function isEmpty(array $summary): bool
    {
        if (($summary['overview'] ?? '') !== '' || ($summary['groups'] ?? []) !== [] || ($summary['highlights'] ?? []) !== []) {
            return false;
        }
        foreach ([...self::LIST_KEYS, ...self::PAIR_KEYS] as $k) {
            if (($summary[$k] ?? []) !== []) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    private static function pairs(mixed $items, int $maxItems, int $maxLabel, int $maxValue): array
    {
        $pairs = [];
        foreach (array_slice(self::arr($items), 0, $maxItems) as $pair) {
            if (! is_array($pair)) {
                continue;
            }
            $label = self::text($pair['label'] ?? '', $maxLabel);
            $value = self::text($pair['value'] ?? '', $maxValue);
            if ($value !== '') {
                $pairs[] = ['label' => $label, 'value' => $value];
            }
        }

        return $pairs;
    }

    /**
     * 접수 기간 — 올바른 날짜(YYYY-MM-DD)만 남기고, 시작이 마감보다 늦으면 시작을 버린다.
     *
     * @return array{0: string, 1: string}
     */
    private static function period(mixed $start, mixed $end): array
    {
        $date = function (mixed $v): string {
            $v = is_string($v) ? trim($v) : '';
            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) !== 1 || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                return '';
            }

            return $v;
        };
        $s = $date($start);
        $e = $date($end);
        if ($s !== '' && $e !== '' && $s > $e) {
            $s = '';
        }

        return [$s, $e];
    }

    /**
     * @return list<string>
     */
    private static function list(mixed $items): array
    {
        $out = [];
        foreach (array_slice(self::arr($items), 0, self::MAX_ITEMS) as $item) {
            $text = self::text($item);
            if ($text !== '') {
                $out[] = $text;
            }
        }

        return $out;
    }

    /**
     * @return array<int, mixed>
     */
    private static function arr(mixed $value): array
    {
        return is_array($value) ? array_values($value) : [];
    }

    private static function text(mixed $value, int $max = self::MAX_TEXT): string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return '';
        }
        $text = strip_tags(html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $text = trim((string) preg_replace('/[ \t]+/u', ' ', $text));
        if (in_array(mb_strtolower(trim($text, " .")), self::PLACEHOLDERS, true)) {
            return '';
        }

        return mb_substr($text, 0, $max);
    }
}
