<?php

namespace Modules\Sirsoft\Jobfit\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 미팅룸 신호 — 내 아바타 위치와 마지막으로 받은 메시지 번호
 */
class MentoringSyncRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'x' => ['required', 'numeric', 'between:-20,20'],
            'z' => ['required', 'numeric', 'between:-20,20'],
            'ry' => ['required', 'numeric', 'between:-50,50'],
            'moving' => ['sometimes', 'boolean'],
            'after' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $moving = $this->input('moving');
        if ($moving === 'true' || $moving === 'false') {
            $this->merge(['moving' => $moving === 'true']);
        }
    }

    /**
     * @return array{x: float, z: float, ry: float, moving: bool}
     */
    public function position(): array
    {
        $data = $this->validated();

        return [
            'x' => (float) $data['x'],
            'z' => (float) $data['z'],
            'ry' => (float) $data['ry'],
            'moving' => (bool) ($data['moving'] ?? false),
        ];
    }
}
