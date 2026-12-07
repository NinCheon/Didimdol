<?php

namespace Modules\Sirsoft\Jobfit\Services\Internship;

use Carbon\CarbonImmutable;
use Modules\Sirsoft\Jobfit\DTO\InternshipCandidate;
use Modules\Sirsoft\Jobfit\Support\SiteDate;
use Throwable;

/**
 * 공공기관 채용정보시스템(잡알리오, job.alio.go.kr)에서 정부출연연구기관 공고를 읽는다
 *
 * 기관 홈페이지가 자동 수집을 막았거나(화학연·독성연) 서버에서 접속되지 않는 기관도 잡알리오에는 공고를 올리는 경우가 있어
 * 기관 게시판 수집을 보완한다. 잡알리오는 robots.txt 로 수집을 막지 않는다(없음). 수집기 이름을 숨기지 않고, 요청 사이를 띄운다.
 *
 * - 목록: /recruit.do?keyword={기관명}&pageSet=50 — 제목·기관명으로 찾는다. 표의 기관명 칸이 그 기관일 때만 쓴다
 *   (다른 기관 공고 제목에 기관명이 들어간 경우를 거른다)
 * - 상세: /recruitview.do?idx={번호} — 「학력정보」 칸(학력무관·고졸·대졸(4년)·석사·박사 …)으로 학사 이하 지원 가능 여부를 본다
 */
class AlioSource
{
    public const SOURCE = 'alio';

    public const BASE = 'https://job.alio.go.kr';

    /** 한 기관에서 읽을 최근 공고 수 */
    public const PAGE_SIZE = 50;

    public function __construct(
        private PageFetcher $fetcher,
    ) {}

    public static function listUrl(string $keyword): string
    {
        return self::BASE.'/recruit.do?'.http_build_query(['keyword' => $keyword, 'pageNo' => 1, 'pageSet' => self::PAGE_SIZE]);
    }

    public static function viewUrl(string $idx): string
    {
        return self::BASE.'/recruitview.do?idx='.rawurlencode($idx);
    }

    /**
     * 기관명으로 찾은 최근 공고 목록 (받지 못하면 null).
     *
     * @return array<int, array{candidate: InternshipCandidate, institute: string, period: array{start: CarbonImmutable|null, end: CarbonImmutable}|null, employment: string}>|null
     */
    public function search(string $instituteName): ?array
    {
        $html = $this->fetcher->get(self::listUrl($instituteName));

        return $html === null ? null : $this->parseList($html, SiteDate::today());
    }

    /**
     * 목록 HTML 을 해석합니다.
     *
     * 줄 형식: 체크박스 | 번호 | 제목(링크 recruitview.do?idx=) | 기관명 | 근무지 | 고용형태 | 등록일(YYYY.MM.DD) | 마감일(YY.MM.DD) | 상태
     *
     * @return array<int, array{candidate: InternshipCandidate, institute: string, period: array{start: CarbonImmutable|null, end: CarbonImmutable}|null, employment: string}>
     */
    public function parseList(string $html, CarbonImmutable $today): array
    {
        $rows = [];
        if (! preg_match_all('#<tr\b[^>]*>(.*?)</tr>#is', $html, $trs)) {
            return [];
        }

        foreach ($trs[1] as $tr) {
            if (! preg_match('#recruitview\.do\?idx=(\d{1,12})#', $tr, $idm)) {
                continue;
            }
            preg_match_all('#<td\b[^>]*>(.*?)</td>#is', $tr, $tds);
            $cells = array_map(fn ($c) => self::text($c), $tds[1] ?? []);
            if (count($cells) < 8) {
                continue;
            }

            $title = $cells[2];
            $institute = $cells[3];
            $posted = $this->date($cells[6], $today);
            if ($title === '' || $institute === '' || $posted === null) {
                continue;
            }
            $deadline = preg_match('/(\d{2,4})\.(\d{1,2})\.(\d{1,2})/', $cells[7], $dm) ? $this->date($dm[0], $today) : null;

            $rows[] = [
                'candidate' => new InternshipCandidate(
                    source: self::SOURCE,
                    sourceKey: 'alio:'.$idm[1],
                    instituteName: $institute,
                    title: mb_substr($title, 0, 300),
                    postedOn: $posted,
                    sourceUrl: self::viewUrl($idm[1]),
                ),
                'institute' => $institute,
                'period' => $deadline !== null && $deadline->greaterThanOrEqualTo($posted) ? ['start' => $posted, 'end' => $deadline] : null,
                'employment' => mb_substr($cells[5], 0, 40),
            ];
        }

        return $rows;
    }

    /**
     * 상세 페이지의 학력 요건 (학사 이하 지원 가능 true · 대학원 학위만 false · 모름 null).
     *
     * @return array{eligible: bool|null, text: string}|null 받지 못하면 null
     */
    public function detail(string $url): ?array
    {
        $html = $this->fetcher->get($url);
        if ($html === null) {
            return null;
        }
        $text = PageFetcher::plainText($html);

        return ['eligible' => self::educationEligible($text), 'text' => $text];
    }

    /**
     * 상세 본문의 「학력정보」 칸으로 학사 이하 지원 가능 여부를 판정합니다.
     */
    public static function educationEligible(string $text): ?bool
    {
        if (! preg_match('/학력정보\s*\n?\s*([^\n]{1,120})/u', $text, $m)) {
            return null;
        }
        $line = preg_replace('/\s+/u', '', $m[1]) ?? '';
        if ($line === '') {
            return null;
        }
        if (preg_match('/학력무관|고졸|고등학교|전문대|대졸|학사|대학졸업|재학/u', $line)) {
            return true;
        }
        if (preg_match('/석사|박사/u', $line)) {
            return false;
        }

        return null;
    }

    private function date(string $value, CarbonImmutable $today): ?CarbonImmutable
    {
        if (! preg_match('/(\d{2,4})\.(\d{1,2})\.(\d{1,2})/', $value, $m)) {
            return null;
        }
        $year = (int) $m[1];
        if ($year < 100) {
            $year += 2000;
        }
        try {
            $date = CarbonImmutable::create($year, (int) $m[2], (int) $m[3], 0, 0, 0, (string) (config('app.timezone') ?: 'UTC'));
        } catch (Throwable) {
            return null;
        }
        if ($date === null || (int) $date->format('n') !== (int) $m[2]) {
            return null;
        }

        // 등록일이 오늘보다 한참 뒤면 잘못 읽은 것
        return $date->greaterThan($today->addYears(2)) ? null : $date;
    }

    private static function text(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
