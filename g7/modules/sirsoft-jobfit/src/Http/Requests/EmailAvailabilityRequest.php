<?php

namespace Modules\Sirsoft\Jobfit\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 회원가입 이메일 중복 확인 요청
 *
 * 형식 규칙은 코어 가입 검증(RegisterRequest)의 email 규칙과 같게 둔다 —
 * 여기서 통과한 값이 가입에서 형식 오류로 다시 막히지 않게 한다.
 */
class EmailAvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 앞뒤 공백을 지웁니다 (가입 화면이 보낸 값 그대로 비교하기 위해 대소문자는 바꾸지 않는다).
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => trim($this->input('email'))]);
        }
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => __('validation.auth.email.required'),
            'email.email' => __('validation.auth.email.email'),
        ];
    }
}
