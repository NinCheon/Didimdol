<?php

namespace Modules\Sirsoft\Jobfit\Services\Internship;

/**
 * robots.txt 준수 판정
 *
 * 기관 사이트를 읽기 전에 그 호스트의 robots.txt 를 확인한다. 우리 수집기 이름 그룹이 있으면 그것을,
 * 없으면 `*` 그룹을 따른다. Allow·Disallow 중 더 긴 규칙이 이긴다. robots.txt 가 없거나(404 등)
 * 받지 못하면 허용으로 본다 (표준 해석). 결과는 실행 동안 호스트별로 기억한다.
 */
class RobotsPolicy
{
    /** robots.txt 에서 우리를 가리키는 이름 */
    public const AGENT_TOKEN = 'didimdolinternshipcollector';

    /** @var array<string, array<int, array{0: bool, 1: string}>> 호스트별 규칙 [허용 여부, 경로 접두] */
    private array $rules = [];

    public function __construct(
        private PageFetcher $fetcher,
    ) {}

    /**
     * 주소를 읽어도 되는지 판정합니다.
     *
     * @param  string  $url  읽을 주소
     * @return bool 허용 여부
     */
    public function allows(string $url): bool
    {
        $parts = parse_url($url);
        if (empty($parts['host'])) {
            return false;
        }
        $origin = ($parts['scheme'] ?? 'https').'://'.$parts['host'];
        $path = ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');

        if (! isset($this->rules[$origin])) {
            $body = $this->fetcher->get($origin.'/robots.txt');
            $this->rules[$origin] = $body !== null && ! str_contains(strtolower(substr($body, 0, 200)), '<html')
                ? $this->parse($body)
                : [];
        }

        return $this->decide($this->rules[$origin], $path);
    }

    /**
     * robots.txt 를 해석해 우리에게 적용되는 규칙만 남깁니다.
     *
     * @param  string  $body  robots.txt 본문
     * @return array<int, array{0: bool, 1: string}> 규칙
     */
    public function parse(string $body): array
    {
        $groups = [];
        $agents = [];
        $inRules = false;

        foreach (preg_split('/\r\n|\r|\n/', $body) ?: [] as $line) {
            $line = trim(preg_replace('/#.*$/', '', $line) ?? '');
            if ($line === '' || ! str_contains($line, ':')) {
                continue;
            }
            [$field, $value] = array_map('trim', explode(':', $line, 2));
            $field = strtolower($field);

            if ($field === 'user-agent') {
                if ($inRules) {
                    $agents = [];
                    $inRules = false;
                }
                $agents[] = strtolower($value);

                continue;
            }
            if ($field === 'allow' || $field === 'disallow') {
                $inRules = true;
                foreach ($agents as $agent) {
                    if ($value !== '') {
                        $groups[$agent][] = [$field === 'allow', $value];
                    } else {
                        $groups[$agent] ??= [];
                    }
                }
            }
        }

        foreach (array_keys($groups) as $agent) {
            if ($agent !== '*' && str_contains(self::AGENT_TOKEN, $agent)) {
                return $groups[$agent];
            }
        }

        return $groups['*'] ?? [];
    }

    /**
     * 경로에 규칙을 적용합니다 (가장 긴 규칙 우선, 같으면 Allow 우선).
     *
     * @param  array<int, array{0: bool, 1: string}>  $rules  규칙
     */
    public function decide(array $rules, string $path): bool
    {
        $best = null;
        foreach ($rules as [$allow, $prefix]) {
            $regex = '#^'.str_replace(['\*', '\$'], ['.*', '$'], preg_quote($prefix, '#')).'#';
            if (preg_match($regex, $path)) {
                $length = strlen($prefix);
                if ($best === null || $length > $best[1] || ($length === $best[1] && $allow)) {
                    $best = [$allow, $length];
                }
            }
        }

        return $best === null || $best[0];
    }
}
