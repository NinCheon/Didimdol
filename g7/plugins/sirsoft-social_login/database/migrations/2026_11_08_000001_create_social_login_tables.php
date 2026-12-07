<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_login_accounts', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('간편 로그인 연결 고유번호');
            $table->foreignId('user_id')->comment('회원 고유번호')->constrained('users');
            $table->string('provider', 20)->comment('제공자 (kakao/google)');
            $table->string('provider_user_id', 100)->comment('제공자 쪽 회원 식별자');
            $table->string('email', 255)->nullable()->comment('제공자가 확인해 준 이메일 (참고용)');
            $table->string('name', 255)->nullable()->comment('제공자가 알려 준 이름·닉네임 (참고용)');
            $table->timestamp('linked_at')->comment('연결 시각');
            $table->timestamp('last_login_at')->nullable()->comment('마지막 간편 로그인 시각');
            $table->timestamps();

            $table->unique(['provider', 'provider_user_id'], 'social_login_accounts_provider_uid_unique');
            $table->unique(['user_id', 'provider'], 'social_login_accounts_user_provider_unique');
        });

        Schema::create('social_login_members', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('간편 가입 회원 고유번호');
            $table->foreignId('user_id')->comment('회원 고유번호')->constrained('users');
            $table->string('signed_up_via', 20)->comment('가입에 쓴 제공자 (kakao/google)');
            $table->boolean('password_set')->default(false)->comment('본인이 비밀번호를 정했는지 (간편 가입은 임의 비밀번호로 시작)');
            $table->timestamps();

            $table->unique('user_id', 'social_login_members_user_unique');
        });

        if (DB::getDriverName() === 'mysql') {
            Schema::table('social_login_accounts', fn (Blueprint $table) => $table->comment('간편 로그인 계정 연결'));
            Schema::table('social_login_members', fn (Blueprint $table) => $table->comment('간편 로그인으로 가입한 회원'));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('social_login_members');
        Schema::dropIfExists('social_login_accounts');
    }
};
