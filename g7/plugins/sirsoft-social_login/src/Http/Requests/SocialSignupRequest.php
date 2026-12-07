<?php

namespace Plugins\Sirsoft\SocialLogin\Http\Requests;

use App\Extension\HookManager;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Plugins\Sirsoft\SocialLogin\Services\TicketStore;

/**
 * 간편 가입
 *
 * 일반 가입(RegisterRequest)과 같은 강도로 검증한다: 같은 기본 규칙 + 다른 확장이 가입 규칙에 덧붙이는
 * core.auth.register_validation_rules 필터(본인인증 정책·마케팅 동의 등). 비밀번호 규칙만 뺀다 —
 * 간편 가입은 임의 비밀번호로 시작한다.
 *
 * 이메일: 제공자가 확인해 준 이메일이 있으면 그것을 쓰고(입력 무시), 없으면(카카오 비즈 앱 아님 등) 필수 입력.
 */
class SocialSignupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'signup_ticket' => ['required', 'string', 'max:128'],
            'name' => 'required|string|max:255',
            'nickname' => 'nullable|string|max:50',
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'language' => 'nullable|string|in:'.implode(',', config('app.supported_locales', ['ko', 'en'])),
            'agree_terms' => 'accepted',
            'agree_privacy' => 'accepted',
            // 가입 이메일 인증을 켠 사이트: 코어 본인인증(purpose=signup)으로 받은 토큰. 검증은 코어 가입 훅이 한다
            'verification_token' => ['nullable', 'string', 'max:256'],
            // 제공자 프로필 사진을 사이트 프로필로 쓸지 (가입 양식의 선택)
            'use_avatar' => ['nullable', 'boolean'],
        ];

        $rules = HookManager::applyFilters('core.auth.register_validation_rules', $rules, $this);
        unset($rules['password'], $rules['password_confirmation']);

        return $rules;
    }

    /**
     * 확인된 이메일이 없는 가입은 이메일을 반드시 입력받는다.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $payload = app(TicketStore::class)->peek('signup', (string) $this->input('signup_ticket'));
                $providerEmail = $payload['profile']['email'] ?? null;
                if ($providerEmail === null && blank($this->input('email'))) {
                    $validator->errors()->add('email', __('validation.auth.email.required'));
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('validation.auth.name.required'),
            'email.email' => __('validation.auth.email.email'),
            'email.unique' => __('sirsoft-social_login::messages.errors.email_exists'),
            'agree_terms.accepted' => __('validation.auth.agree_terms.accepted'),
            'agree_privacy.accepted' => __('validation.auth.agree_privacy.accepted'),
        ];
    }
}
