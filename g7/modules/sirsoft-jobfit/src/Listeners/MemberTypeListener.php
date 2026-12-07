<?php

namespace Modules\Sirsoft\Jobfit\Listeners;

use App\Contracts\Extension\HookListenerInterface;
use App\Models\User;
use Illuminate\Validation\Rule;
use Modules\Sirsoft\Jobfit\Enums\MemberType;
use Modules\Sirsoft\Jobfit\Services\MemberTypeService;

/**
 * 가입 때 회원 유형(일반 사용자·멘토)을 받고, 화면에 회원 유형을 알린다
 *
 * - core.auth.register_validation_rules: member_type 규칙 추가 (일반 가입·간편 가입 모두 이 필터를 거친다)
 * - core.auth.after_register: 멘토면 멘토 역할 부여 (sync — 가입 응답 직후 화면이 곧바로 회원 정보를 읽는다)
 * - core.user.filter_resource_data: currentUser 에 didimdol.member_type · didimdol.is_mentor 를 싣는다
 */
class MemberTypeListener implements HookListenerInterface
{
    public function __construct(
        private MemberTypeService $memberTypes,
    ) {}

    public static function getSubscribedHooks(): array
    {
        return [
            'core.auth.register_validation_rules' => ['method' => 'addRegisterRule', 'priority' => 20, 'type' => 'filter'],
            'core.auth.after_register' => ['method' => 'applyMemberType', 'priority' => 20, 'sync' => true],
            'core.user.filter_resource_data' => ['method' => 'injectMemberType', 'priority' => 30, 'type' => 'filter'],
        ];
    }

    public function handle(...$args): void {}

    /**
     * @param  array<string, mixed>  $rules  가입 검증 규칙
     * @return array<string, mixed>
     */
    public function addRegisterRule(array $rules): array
    {
        $rules['member_type'] = ['nullable', 'string', Rule::in(MemberType::values())];

        return $rules;
    }

    /**
     * @param  array<string, mixed>  $context  가입 컨텍스트 (registration_data = 검증된 가입 값)
     */
    public function applyMemberType(User $user, array $context = []): void
    {
        $this->memberTypes->applyOnSignup($user, $context['registration_data']['member_type'] ?? null);
    }

    /**
     * @param  array<string, mixed>  $data  회원 리소스 값
     * @return array<string, mixed>
     */
    public function injectMemberType(array $data, User $user): array
    {
        $data['didimdol'] = [
            'member_type' => $this->memberTypes->typeOf($user)->value,
            'is_mentor' => $this->memberTypes->isMentorOrAbove($user),
        ];

        return $data;
    }
}
