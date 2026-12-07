<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jobfit_user_profiles', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('맞는자리 사용자 상태표 고유번호');
            $table->foreignId('user_id')->comment('사용자 고유번호')->constrained('users')->cascadeOnDelete();
            $table->string('region', 32)->default('daegu-gyeongbuk')->comment('희망 지역');
            $table->json('target_roles')->nullable()->comment('관심 직무');
            $table->json('prepared_requirement_keys')->nullable()->comment('준비 요건 키');
            $table->json('preferred_work_tags')->nullable()->comment('선호 작업 특성 키');
            $table->json('avoid_work_tags')->nullable()->comment('비선호 작업 특성 키');
            $table->text('experience_summary')->nullable()->comment('경험 서술');
            $table->timestamps();

            $table->unique('user_id', 'jobfit_user_profiles_user_id_unique');
        });

        if (DB::getDriverName() === 'mysql') {
            Schema::table('jobfit_user_profiles', function (Blueprint $table) {
                $table->comment('맞는자리 사용자 상태표');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('jobfit_user_profiles');
    }
};