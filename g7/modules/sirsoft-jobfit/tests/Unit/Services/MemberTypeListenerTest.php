<?php

namespace Modules\Sirsoft\Jobfit\Tests\Unit\Services;

use Modules\Sirsoft\Jobfit\Enums\MemberType;
use Modules\Sirsoft\Jobfit\Listeners\MemberTypeListener;
use Modules\Sirsoft\Jobfit\Services\MemberTypeService;
use Modules\Sirsoft\Jobfit\Tests\ModuleTestCase;

/**
 * 회원 유형 — 가입 규칙과 값 어휘
 */
class MemberTypeListenerTest extends ModuleTestCase
{
    public function test_가입_규칙에_member_type_을_더하고_기존_규칙은_그대로_둔다(): void
    {
        $listener = new MemberTypeListener((new \ReflectionClass(MemberTypeService::class))->newInstanceWithoutConstructor());
        $rules = $listener->addRegisterRule(['email' => 'required']);

        $this->assertSame('required', $rules['email']);
        $this->assertSame('nullable', $rules['member_type'][0]);
        $this->assertSame(['user', 'mentor'], MemberType::values());
    }

    public function test_멘토_역할과_권한_식별자(): void
    {
        $this->assertSame('sirsoft-jobfit.mentor', MemberType::MENTOR_ROLE);
        $this->assertSame('sirsoft-jobfit.mentor.access', MemberType::MENTOR_PERMISSION);
    }
}
