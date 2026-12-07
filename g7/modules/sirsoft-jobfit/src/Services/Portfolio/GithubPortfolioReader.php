<?php

namespace Modules\Sirsoft\Jobfit\Services\Portfolio;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * GitHub 공개 정보를 읽어 AI 에게 넘길 글로 만든다
 *
 * 요청은 고정 호스트(api.github.com)로만 나가므로 사용자가 넣은 주소로 서버가 임의 요청을 보내지 않는다.
 * 사용자 주소(github.com/아이디) 면 최근 저장소 여러 개를, 저장소 주소(github.com/아이디/저장소) 면 그 저장소를 중심으로 읽는다.
 * 비공개 저장소는 읽지 않는다(토큰을 쓰지 않는다).
 */
class GithubPortfolioReader
{
    private const API = 'https://api.github.com';

    /** 저장소 수·README 길이 상한 — AI 입력이 커지면 비용과 시간이 그만큼 는다 */
    private const MAX_REPOS = 12;

    private const README_REPOS = 4;

    private const README_CHARS = 5000;

    /**
     * github.com 주소에서 아이디·저장소를 꺼냅니다.
     *
     * @return array{owner: string, repo: ?string}|null 형식이 맞지 않으면 null
     */
    public static function parse(string $url): ?array
    {
        $url = trim($url);
        if (preg_match('#^https?://(?:www\.)?github\.com/([A-Za-z0-9](?:[A-Za-z0-9-]{0,38}))(?:/([A-Za-z0-9._-]{1,100})(?:/[^?\#]*)?)?/?(?:[?\#].*)?$#', $url, $m) !== 1) {
            return null;
        }
        $repo = $m[2] ?? null;
        if ($repo !== null && (str_ends_with($repo, '.git'))) {
            $repo = substr($repo, 0, -4);
        }
        // 점만으로 된 이름(. ..)은 경로 이동으로 읽힐 수 있다
        if ($repo !== null && trim($repo, '.') === '') {
            return null;
        }

        return ['owner' => $m[1], 'repo' => ($repo === '' || $repo === null) ? null : $repo];
    }

    /**
     * 공개 정보를 읽어 글로 정리합니다.
     *
     * @throws PortfolioException github_not_found · github_unavailable · github_empty
     */
    public function read(string $url): string
    {
        $target = self::parse($url) ?? throw new PortfolioException('github_not_found');
        $owner = $target['owner'];

        $user = $this->get('/users/'.rawurlencode($owner));
        $lines = ['# GitHub 사용자: '.$owner];
        foreach (['name' => '이름', 'bio' => '소개', 'company' => '소속', 'blog' => '블로그'] as $key => $label) {
            if (is_string($user[$key] ?? null) && trim($user[$key]) !== '') {
                $lines[] = $label.': '.mb_substr(trim($user[$key]), 0, 300);
            }
        }

        if ($target['repo'] !== null) {
            $repos = [$this->get('/repos/'.rawurlencode($owner).'/'.rawurlencode($target['repo']))];
        } else {
            $all = $this->get('/users/'.rawurlencode($owner).'/repos?sort=pushed&per_page=30&type=owner');
            $repos = array_values(array_filter($all, fn ($r) => is_array($r) && ($r['fork'] ?? false) === false));
            usort($repos, fn ($a, $b) => ((int) ($b['stargazers_count'] ?? 0) <=> (int) ($a['stargazers_count'] ?? 0)) ?: strcmp((string) ($b['pushed_at'] ?? ''), (string) ($a['pushed_at'] ?? '')));
            $repos = array_slice($repos, 0, self::MAX_REPOS);
        }

        if ($repos === []) {
            throw new PortfolioException('github_empty');
        }

        foreach ($repos as $i => $repo) {
            $name = (string) ($repo['name'] ?? '');
            $lines[] = '';
            $lines[] = '## 저장소: '.$name;
            foreach (['description' => '설명', 'language' => '주 언어', 'pushed_at' => '최근 수정'] as $key => $label) {
                if (is_string($repo[$key] ?? null) && $repo[$key] !== '') {
                    $lines[] = $label.': '.mb_substr($repo[$key], 0, 300);
                }
            }
            if (! empty($repo['topics']) && is_array($repo['topics'])) {
                $lines[] = '주제: '.implode(', ', array_slice(array_filter($repo['topics'], 'is_string'), 0, 15));
            }
            $lines[] = '별: '.(int) ($repo['stargazers_count'] ?? 0);
            if ($i < self::README_REPOS && $name !== '') {
                $readme = $this->readme($owner, $name);
                if ($readme !== '') {
                    $lines[] = '### README (앞부분)';
                    $lines[] = $readme;
                }
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @return array<mixed>
     *
     * @throws PortfolioException
     */
    private function get(string $path): array
    {
        try {
            $response = Http::acceptJson()->withHeaders(['User-Agent' => 'didimdol-portfolio'])->timeout(10)->get(self::API.$path);
        } catch (Throwable $e) {
            Log::error('GitHub 포트폴리오 읽기 실패', ['path' => $path, 'error' => $e->getMessage()]);
            throw new PortfolioException('github_unavailable', 502);
        }
        if ($response->status() === 404) {
            throw new PortfolioException('github_not_found');
        }
        if (! $response->successful()) {
            // 403 = 시간당 요청 한도(비로그인 60회) 초과가 대부분이다
            Log::error('GitHub 포트폴리오 읽기 실패', ['path' => $path, 'status' => $response->status()]);
            throw new PortfolioException('github_unavailable', 502);
        }

        return (array) $response->json();
    }

    private function readme(string $owner, string $repo): string
    {
        try {
            $response = Http::withHeaders(['Accept' => 'application/vnd.github.raw', 'User-Agent' => 'didimdol-portfolio'])
                ->timeout(10)->get(self::API.'/repos/'.rawurlencode($owner).'/'.rawurlencode($repo).'/readme');
        } catch (Throwable) {
            return '';
        }

        return $response->successful() ? mb_substr(trim($response->body()), 0, self::README_CHARS) : '';
    }
}
