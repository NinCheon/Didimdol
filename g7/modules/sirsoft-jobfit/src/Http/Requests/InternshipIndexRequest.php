<?php

namespace Modules\Sirsoft\Jobfit\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Sirsoft\Jobfit\Enums\InternshipTarget;

/**
 * 정부출연연구기관 인턴 공고 목록 (사용자) 조회 조건
 */
class InternshipIndexRequest extends FormRequest
{
    /** 분야 키 (자기상태표·직무 탐색과 같은 어휘) */
    public const FIELDS = ['mech', 'elec', 'chem', 'it', 'ai', 'material', 'energy', 'infra'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * 쿼리 문자열의 불리언("true"/"1")을 정규화합니다. 해석할 수 없는 값은 그대로 두어 422 로 돌려준다.
     */
    protected function prepareForValidation(): void
    {
        $value = $this->query('include_closed');
        if (in_array($value, ['true', '1', 'false', '0'], true)) {
            $this->merge(['include_closed' => in_array($value, ['true', '1'], true)]);
        }
    }

    public function rules(): array
    {
        return [
            'field' => ['nullable', 'string', Rule::in(self::FIELDS)],
            'target' => ['nullable', 'string', Rule::in(InternshipTarget::values())],
            'q' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'string', Rule::in(['deadline', 'latest'])],
            'include_closed' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }
}
