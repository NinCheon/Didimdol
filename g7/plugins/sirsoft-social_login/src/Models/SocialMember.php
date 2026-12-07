<?php

namespace Plugins\Sirsoft\SocialLogin\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 간편 로그인으로 가입한 회원 (비밀번호를 본인이 정했는지 추적)
 *
 * 간편 가입 회원은 임의 비밀번호로 시작하므로, 마지막 간편 로그인 연결을 해제하면 로그인할 수단이
 * 없어진다. 비밀번호를 바꾸면(core.auth.after_password_changed) password_set 이 참이 된다.
 */
class SocialMember extends Model
{
    protected $table = 'social_login_members';

    protected $fillable = ['user_id', 'signed_up_via', 'password_set'];

    protected function casts(): array
    {
        return ['password_set' => 'boolean'];
    }
}
