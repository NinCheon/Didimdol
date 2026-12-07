<?php

namespace Plugins\Sirsoft\SocialLogin\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Plugins\Sirsoft\SocialLogin\Enums\SocialProvider;

/**
 * 회원 ↔ 간편 로그인 계정 연결
 */
class SocialAccount extends Model
{
    protected $table = 'social_login_accounts';

    protected $fillable = ['user_id', 'provider', 'provider_user_id', 'email', 'name', 'linked_at', 'last_login_at'];

    protected function casts(): array
    {
        return [
            'provider' => SocialProvider::class,
            'linked_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
