<?php

namespace Modules\Sirsoft\Jobfit\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 미팅룸 채팅 메시지
 */
class SendMentoringMessageRequest extends FormRequest
{
    public const MAX_LENGTH = 500;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:'.self::MAX_LENGTH],
        ];
    }
}
