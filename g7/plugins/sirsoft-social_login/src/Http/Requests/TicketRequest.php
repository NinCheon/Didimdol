<?php

namespace Plugins\Sirsoft\SocialLogin\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 일회용 확인값 하나를 받는 요청 (로그인 교환 · 가입 미리 채우기)
 */
class TicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ticket' => ['required', 'string', 'max:128'],
        ];
    }
}
