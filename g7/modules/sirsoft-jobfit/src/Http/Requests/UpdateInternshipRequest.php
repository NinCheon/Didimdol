<?php

namespace Modules\Sirsoft\Jobfit\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Sirsoft\Jobfit\Enums\InternshipCategory;
use Modules\Sirsoft\Jobfit\Enums\InternshipStatus;
use Modules\Sirsoft\Jobfit\Enums\InternshipTarget;

/**
 * 정부출연연구기관 인턴 공고 수정 (관리자) — 공개 상태·접수 기간·구분·지원 대상
 */
class UpdateInternshipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 빈 문자열 날짜는 "지움" 으로 본다.
     */
    protected function prepareForValidation(): void
    {
        foreach (['apply_start_on', 'apply_end_on'] as $key) {
            if ($this->has($key) && $this->input($key) === '') {
                $this->merge([$key => null]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'string', Rule::in(InternshipStatus::values())],
            'category' => ['sometimes', 'string', Rule::in(InternshipCategory::values())],
            'apply_start_on' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'apply_end_on' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:apply_start_on'],
            'targets' => ['sometimes', 'array'],
            'targets.*' => ['string', Rule::in(InternshipTarget::values())],
        ];
    }
}
