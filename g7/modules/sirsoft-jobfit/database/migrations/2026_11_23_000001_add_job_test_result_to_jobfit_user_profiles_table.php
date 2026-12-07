<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * AI 직무검사 결과를 회원 자기상태표에 저장한다.
 *
 * 비어 있어도 되는 컬럼이라 기존 행에 영향이 없다 (검사를 하지 않은 회원은 null).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jobfit_user_profiles', function (Blueprint $table) {
            $table->json('test_result')->nullable()->after('next_step')->comment('AI 직무검사 결과 (답 20개·유형별 개수·비율·대표 유형)');
            $table->timestamp('tested_at')->nullable()->after('test_result')->comment('AI 직무검사를 마친 시각');
        });
    }

    public function down(): void
    {
        Schema::table('jobfit_user_profiles', function (Blueprint $table) {
            $table->dropColumn(['test_result', 'tested_at']);
        });
    }
};
