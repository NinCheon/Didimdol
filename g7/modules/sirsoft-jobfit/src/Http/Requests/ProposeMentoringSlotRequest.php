<?php

namespace Modules\Sirsoft\Jobfit\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Modules\Sirsoft\Jobfit\Support\SiteDate;
use Throwable;

/**
 * 멘토링 시작 시각 제안 — 화면의 날짜·시각 입력(YYYY-MM-DDTHH:mm)을 사이트 시간대로 읽는다
 *
 * 30분 뒤부터 60일 안까지, 10분 단위로만 받는다.
 */
class ProposeMentoringSlotRequest extends FormRequest
{
    public const MIN_LEAD_MINUTES = 30;

    public const MAX_DAYS_AHEAD = 60;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'starts_at' => ['required', 'string', 'regex:/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(:\d{2})?$/'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->has('starts_at')) {
                return;
            }
            $at = $this->startsAt();
            if ($at === null) {
                $v->errors()->add('starts_at', __('sirsoft-jobfit::messages.mentoring.validation.invalid_time'));

                return;
            }
            $now = CarbonImmutable::now();
            if ($at->lessThan($now->addMinutes(self::MIN_LEAD_MINUTES))) {
                $v->errors()->add('starts_at', __('sirsoft-jobfit::messages.mentoring.validation.too_soon', ['minutes' => self::MIN_LEAD_MINUTES]));
            } elseif ($at->greaterThan($now->addDays(self::MAX_DAYS_AHEAD))) {
                $v->errors()->add('starts_at', __('sirsoft-jobfit::messages.mentoring.validation.too_far', ['days' => self::MAX_DAYS_AHEAD]));
            } elseif ((int) $at->format('i') % 10 !== 0) {
                $v->errors()->add('starts_at', __('sirsoft-jobfit::messages.mentoring.validation.step'));
            }
        });
    }

    /**
     * 입력한 시각 (사이트 시간대로 읽어 UTC 로).
     */
    public function startsAt(): ?CarbonImmutable
    {
        $raw = str_replace(' ', 'T', (string) $this->input('starts_at', ''));
        $raw = substr($raw, 0, 16);
        try {
            $at = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $raw, SiteDate::timezone());
        } catch (Throwable) {
            return null;
        }

        return $at instanceof CarbonImmutable && $at->format('Y-m-d\TH:i') === $raw ? $at->utc() : null;
    }
}
