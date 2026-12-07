<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 디딤돌 자기상태표 항목 추가.
 *
 * 기존 맞는자리 항목(지역·관심 직무 키 등)은 그대로 두고, 자유 서술형 기록 다섯 가지를 더한다.
 * 모두 비어 있어도 되는 컬럼이라 기존 행에 영향이 없다.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jobfit_user_profiles', function (Blueprint $table) {
            $table->json('interest_fields')->nullable()->after('experience_summary')->comment('관심 연구 분야 키 목록');
            $table->string('interest_note', 200)->nullable()->after('interest_fields')->comment('관심 있는 일');
            $table->text('experience_note')->nullable()->after('interest_note')->comment('해 본 경험');
            $table->string('explore_note', 200)->nullable()->after('experience_note')->comment('더 알아볼 것');
            $table->string('next_step', 200)->nullable()->after('explore_note')->comment('다음 한 칸');
        });
    }

    public function down(): void
    {
        Schema::table('jobfit_user_profiles', function (Blueprint $table) {
            $table->dropColumn(['interest_fields', 'interest_note', 'experience_note', 'explore_note', 'next_step']);
        });
    }
};
