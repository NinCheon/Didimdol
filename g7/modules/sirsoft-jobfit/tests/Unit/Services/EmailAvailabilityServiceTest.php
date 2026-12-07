<?php

namespace Modules\Sirsoft\Jobfit\Tests\Unit\Services;

use App\Contracts\Repositories\UserRepositoryInterface;
use App\Models\User;
use Mockery;
use Modules\Sirsoft\Jobfit\Http\Requests\EmailAvailabilityRequest;
use Modules\Sirsoft\Jobfit\Services\EmailAvailabilityService;
use Modules\Sirsoft\Jobfit\Tests\ModuleTestCase;

/**
 * 회원가입 이메일 중복 확인
 *
 * 배경: 코어 가입은 본인 확인을 이메일 중복 검사보다 먼저 요구해, 이미 가입된 이메일도
 *   인증번호 메일을 받은 뒤에야 "이미 사용 중" 을 알 수 있었다. 가입 화면이 이 확인을 먼저 거친다.
 */
class EmailAvailabilityServiceTest extends ModuleTestCase
{
    public function test_가입된_이메일이면_사용할_수_없다(): void
    {
        $users = Mockery::mock(UserRepositoryInterface::class);
        $users->shouldReceive('findByEmail')->with('taken@example.com')->andReturn(new User);

        $this->assertFalse((new EmailAvailabilityService($users))->isAvailable('taken@example.com'));
    }

    public function test_가입되지_않은_이메일이면_사용할_수_있다(): void
    {
        $users = Mockery::mock(UserRepositoryInterface::class);
        $users->shouldReceive('findByEmail')->with('new@example.com')->andReturn(null);

        $this->assertTrue((new EmailAvailabilityService($users))->isAvailable('new@example.com'));
    }

    public function test_형식_규칙은_코어_가입_검증과_같다(): void
    {
        $rules = (new EmailAvailabilityRequest)->rules();

        $this->assertSame(['required', 'string', 'email', 'max:255'], $rules['email']);
    }
}
