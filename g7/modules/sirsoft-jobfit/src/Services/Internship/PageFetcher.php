<?php

namespace Modules\Sirsoft\Jobfit\Services\Internship;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * 외부 공고 페이지를 받아 UTF-8 문자열로 돌려준다.
 *
 * 일부 기관 사이트는 EUC-KR 로 응답하므로 Content-Type·meta 의 charset 을 보고 변환한다.
 * 실패는 예외가 아니라 null — 수집은 공고 단위로 계속돼야 한다.
 */
class PageFetcher
{
    /** 수집기 User-Agent (일부 기관 사이트는 UA 가 없으면 차단한다) */
    private const USER_AGENT = 'Mozilla/5.0 (compatible; DidimdolInternshipCollector/1.0; +https://your-domain.example)';

    /**
     * 주소의 본문을 가져옵니다.
     *
     * @param  string  $url  가져올 주소 (http/https 만)
     * @return string|null UTF-8 본문, 실패 시 null
     */
    public function get(string $url): ?string
    {
        if (! preg_match('#^https?://#i', $url)) {
            return null;
        }

        try {
            $response = Http::withHeaders(['User-Agent' => self::USER_AGENT, 'Accept-Language' => 'ko-KR,ko;q=0.9'])
                ->timeout(20)
                ->connectTimeout(10)
                ->retry(2, 500, throw: false)
                ->get($url);
        } catch (Throwable) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        return $this->toUtf8($response->body(), (string) $response->header('Content-Type'));
    }

    /**
     * 본문을 UTF-8 로 변환합니다.
     *
     * @param  string  $body  원본 본문
     * @param  string  $contentType  Content-Type 헤더
     * @return string UTF-8 본문
     */
    public function toUtf8(string $body, string $contentType = ''): string
    {
        $charset = null;
        if (preg_match('/charset=([\w-]+)/i', $contentType, $m)) {
            $charset = strtolower($m[1]);
        } elseif (preg_match('/<meta[^>]+charset=["\']?([\w-]+)/i', substr($body, 0, 2048), $m)) {
            $charset = strtolower($m[1]);
        }

        if (in_array($charset, ['euc-kr', 'ks_c_5601-1987', 'cp949', 'x-windows-949'], true)) {
            return mb_convert_encoding($body, 'UTF-8', 'CP949');
        }

        return mb_check_encoding($body, 'UTF-8') ? $body : mb_convert_encoding($body, 'UTF-8', 'CP949');
    }

    /**
     * HTML 을 평문으로 바꿉니다 (스크립트·스타일 제거, 엔티티 해제, 공백 정리).
     *
     * @param  string  $html  HTML
     * @return string 평문
     */
    public static function plainText(string $html): string
    {
        $html = preg_replace('#<(script|style|noscript)\b[^>]*>.*?</\1>#is', ' ', $html) ?? '';
        $html = preg_replace('#<br\s*/?>|</(p|div|li|tr|td|th|h\d)>#i', "\n", $html) ?? '';
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/[ \t\x{00A0}]+/u', ' ', $text) ?? '');
    }
}
