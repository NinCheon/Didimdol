<?php

namespace Modules\Sirsoft\Jobfit\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 정부출연연구기관 인턴 공고 수집 설정 저장
 */
class UpdateInternshipSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'auto_publish' => ['sometimes', 'boolean'],
            'expire_days' => ['sometimes', 'integer', 'min:7', 'max:90'],
        ];
    }
}
