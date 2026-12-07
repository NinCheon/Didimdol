<?php

namespace Modules\Sirsoft\Jobfit\Support;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * 사이트 기준 「오늘」 날짜
 *
 * 서버 시계(app.timezone)는 UTC 이고, 공고의 접수 기간은 기관이 한국 날짜로 적은 값이다.
 * UTC 의 오늘을 쓰면 한국 자정~오전 9시 사이에 하루가 밀려 D-day·접수 중 판정이 틀린다
 * (예: 한국 11월 10일 새벽인데 오늘을 11월 9일로 계산).
 *
 * 사이트 시간대는 관리자 환경설정의 일반 > 시간대(general.timezone)가 app.default_user_timezone 으로 주입된다.
 * 돌려주는 값은 「그 시간대의 오늘 날짜」를 app.timezone 의 자정으로 만든 것이다 —
 * DB 의 date 컬럼(app.timezone 기준으로 읽힌다)과 같은 기준이라 날짜 차이가 정수로 떨어진다.
 */
final class SiteDate
{
    public static function timezone(): string
    {
        $tz = (string) (config('app.default_user_timezone') ?: config('app.timezone') ?: 'UTC');
        try {
            new \DateTimeZone($tz);
        } catch (Throwable) {
            return (string) (config('app.timezone') ?: 'UTC');
        }

        return $tz;
    }

    /**
     * 사이트 시간대의 오늘 (app.timezone 자정).
     *
     * @param  CarbonImmutable|null  $now  기준 시각 (테스트용, 기본 지금)
     */
    public static function today(?CarbonImmutable $now = null): CarbonImmutable
    {
        $siteDay = ($now ?? CarbonImmutable::now())->setTimezone(self::timezone())->toDateString();

        return CarbonImmutable::createFromFormat('!Y-m-d', $siteDay, (string) (config('app.timezone') ?: 'UTC'));
    }
}
