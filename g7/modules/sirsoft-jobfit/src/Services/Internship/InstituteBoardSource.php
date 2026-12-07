<?php

namespace Modules\Sirsoft\Jobfit\Services\Internship;

use Carbon\CarbonImmutable;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Modules\Sirsoft\Jobfit\DTO\InternshipCandidate;
use Modules\Sirsoft\Jobfit\Support\SiteDate;

/**
 * 정부출연연구기관 채용 게시판 수집원 — 기관 홈페이지의 채용 게시판 목록을 직접 읽는다.
 *
 * 게시판 구조는 기관마다 다르지만 「공고 링크 + 같은 줄의 날짜」 라는 공통점이 있다. 그래서 기관별로
 * 링크 식별 정규식만 두고(InstituteBoards), 줄(row)은 링크를 감싼 요소 중 날짜가 들어 있는 가장
 * 가까운 것으로 찾는다 — 표(tr)·목록(ul/li)·카드(div) 어느 구조든 같은 방식으로 읽힌다.
 *
 * 목록 줄에 접수 기간이 바로 나오는 게시판이 많아(생명연·한의학연·철도연·건설연 등) 그 기간도 함께 돌려준다.
 */
class InstituteBoardSource
{
    public const KEY = 'institute';

    /** 날짜 표기: 2026-11-02 · 2026.11.02 · 2026/11/02 · 26.11.02 */
    private const DATE = '/(?<!\d)((?:20)?\d{2})\s*[.\-\/]\s*(\d{1,2})\s*[.\-\/]\s*(\d{1,2})(?!\d)/';

    public function __construct(
        private PageFetcher $fetcher,
        private ApplyPeriodParser $periodParser,
    ) {}

    /**
     * 게시판 목록을 읽습니다.
     *
     * @param  string  $code  기관 코드
     * @param  array{list: string, link: string, view: string, detail: bool}  $board  게시판 설정
     * @return array<int, array{candidate: InternshipCandidate, period: array{start: CarbonImmutable|null, end: CarbonImmutable}|null, dated: bool}>|null 목록, 받지 못하면 null
     */
    public function read(string $code, array $board): ?array
    {
        $html = $this->fetcher->get($board['list']);

        return $html === null ? null : $this->parse($code, $board, $html, SiteDate::today());
    }

    /**
     * 목록 HTML 을 해석합니다.
     *
     * @param  string  $code  기관 코드
     * @param  array{list: string, link: string, view: string, detail: bool}  $board  게시판 설정
     * @param  string  $html  목록 페이지 HTML (UTF-8)
     * @param  CarbonImmutable  $today  오늘 (미래 날짜 판정 기준)
     * @return array<int, array{candidate: InternshipCandidate, period: array{start: CarbonImmutable|null, end: CarbonImmutable}|null, dated: bool}>
     */
    public function parse(string $code, array $board, string $html, CarbonImmutable $today): array
    {
        $xpath = $this->xpath($html);
        $items = [];
        $seen = [];

        /** @var DOMElement $anchor */
        foreach ($xpath->query('//a | //*[@onclick]') ?: [] as $anchor) {
            $target = $anchor->getAttribute('href').' '.$anchor->getAttribute('onclick');
            if (! preg_match($board['link'], html_entity_decode($target), $m) || isset($seen[$m[1]])) {
                continue;
            }
            $title = $this->clean($anchor->nodeName === 'a'
                ? ($anchor->getAttribute('title') ?: $anchor->textContent)
                : $this->titleOfRow($xpath, $anchor));
            $title = $this->clean(preg_replace('/\s*자세히\s*보기$|^(새글|new|공지|채용(정보)?)\s+|\s+(새글|new)$/iu', '', $title) ?? '');
            if (mb_strlen($title) < 4) {
                continue;
            }
            $seen[$m[1]] = true;

            $rowText = $anchor->nodeName === 'a' ? $this->rowText($anchor) : $this->textOf($anchor);
            [$postedOn, $period] = $this->datesFrom($rowText, $today);

            $items[] = [
                'candidate' => new InternshipCandidate(
                    source: self::KEY,
                    sourceKey: $code.':'.$m[1],
                    instituteName: InstituteCatalog::get($code)['name'] ?? $code,
                    title: $title,
                    postedOn: $postedOn,
                    sourceUrl: str_replace('{id}', rawurlencode($m[1]), $board['view']),
                ),
                'period' => $period,
                'dated' => $rowText !== '' && preg_match(self::DATE, $rowText) === 1,
            ];
        }

        return $items;
    }

    /**
     * 링크가 속한 줄의 텍스트: 표의 tr, 아니면 링크를 감싼 요소 중 날짜가 들어 있는 가장 가까운 것 (최대 5단계, 600자 이하).
     */
    private function rowText(DOMElement $anchor): string
    {
        // 표 게시판이면 줄(tr) 전체를 본다 — 제목 칸 안에 모바일용 날짜(게시일만)가 따로 들어 있는 경우가 있다
        for ($node = $anchor->parentNode, $depth = 0; $node instanceof DOMElement && $depth < 8; $node = $node->parentNode, $depth++) {
            if ($node->nodeName === 'tr') {
                $text = $this->textOf($node);
                if (mb_strlen($text) <= 800 && preg_match(self::DATE, $text)) {
                    return $text;
                }
                break;
            }
        }

        $node = $anchor->parentNode;
        for ($depth = 0; $node instanceof DOMElement && $depth < 5; $depth++, $node = $node->parentNode) {
            $text = $this->textOf($node);
            if (mb_strlen($text) > 600) {
                break;
            }
            if (preg_match(self::DATE, $text)) {
                return $text;
            }
        }

        return '';
    }

    /**
     * 줄 텍스트에서 게시일과 접수 기간을 정합니다.
     *
     * - 「A ~ B」 기간이 있으면 접수 기간
     * - 아니면 날짜가 두 개이고 둘째가 첫째 뒤(120일 이내)면 「게시일 + 마감일」 로 본다 (예: 과학기술연)
     * - 그것도 아니고 오늘 뒤 날짜가 하나뿐이면 마감일 (시작일 모름)
     * - 게시일은 오늘 이전의 첫 날짜, 없으면 오늘 (처음 본 날)
     *
     * @return array{0: CarbonImmutable, 1: array{start: CarbonImmutable|null, end: CarbonImmutable}|null}
     */
    public function datesFrom(string $rowText, CarbonImmutable $today): array
    {
        $period = $rowText !== '' ? $this->periodParser->parse($rowText, requireLabel: false) : null;

        $dates = [];
        if (preg_match_all(self::DATE, $rowText, $all, PREG_SET_ORDER)) {
            foreach ($all as $d) {
                $year = strlen($d[1]) === 2 ? 2000 + (int) $d[1] : (int) $d[1];
                if (checkdate((int) $d[2], (int) $d[3], $year)) {
                    $dates[] = CarbonImmutable::create($year, (int) $d[2], (int) $d[3])->startOfDay();
                }
            }
        }

        // 같은 날짜가 여러 칸에 반복되는 게시판이 있다 (제목 칸의 모바일용 게시일 + 게시일 칸)
        $dates = array_values(array_reduce($dates, function (array $carry, CarbonImmutable $d) {
            $carry[$d->toDateString()] ??= $d;

            return $carry;
        }, []));

        if ($period === null && count($dates) >= 2 && $dates[1]->greaterThan($dates[0]) && $dates[0]->diffInDays($dates[1]) <= 120) {
            $period = ['start' => $dates[0], 'end' => $dates[1]];
        }

        // 오늘 뒤의 날짜가 하나뿐이면 마감일로 본다 (예: 기계연 「진행중 … 2026-12-18」)
        if ($period === null) {
            $future = array_values(array_filter($dates, fn (CarbonImmutable $d) => $d->greaterThan($today)));
            if (count($future) === 1 && $today->diffInDays($future[0]) <= 120) {
                $period = ['start' => null, 'end' => $future[0]];
            }
        }

        $posted = null;
        foreach ($dates as $date) {
            if ($date->lessThanOrEqualTo($today)) {
                $posted = $date;
                break;
            }
        }

        return [$posted ?? $today, $period];
    }

    /**
     * 줄 전체가 링크인 경우의 제목: 제목 칸(class 에 tit·title·subject)이 있으면 그것, 없으면 가장 긴 칸.
     */
    private function titleOfRow(DOMXPath $xpath, DOMElement $row): string
    {
        $cell = $xpath->query('.//*[contains(@class,"tit") or contains(@class,"subject")]', $row)->item(0);
        if ($cell !== null) {
            return $cell->textContent;
        }
        $best = '';
        foreach ($xpath->query('./td | ./div | ./li', $row) ?: [] as $child) {
            $text = $this->clean($child->textContent);
            if (mb_strlen($text) > mb_strlen($best)) {
                $best = $text;
            }
        }

        return $best;
    }

    private function xpath(string $html): DOMXPath
    {
        // 본문은 이미 UTF-8 로 바뀌어 있다. 문서의 charset 선언(예: euc-kr)이 남아 있으면 libxml 이 그것을 따라 글자가 깨진다.
        $html = preg_replace('/<meta[^>]+charset[^>]*>/i', '', $html) ?? $html;
        $doc = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($doc);
    }

    /**
     * 노드의 글자를 텍스트 조각마다 띄어 읽습니다 — textContent 는 칸 사이를 붙여 「2026-09-302262」 처럼 날짜와 숫자를 잇는다.
     */
    private function textOf(DOMNode $node): string
    {
        $parts = [];
        foreach ((new DOMXPath($node->ownerDocument))->query('.//text()', $node) ?: [] as $text) {
            $parts[] = $text->nodeValue;
        }

        return $this->clean(implode(' ', $parts));
    }

    private function clean(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }
}
