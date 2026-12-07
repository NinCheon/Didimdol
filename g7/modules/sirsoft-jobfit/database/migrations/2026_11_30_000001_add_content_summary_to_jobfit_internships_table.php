<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 공고 내용 AI 정리 — 상세 본문·첨부 파일 글자를 Claude 가 항목별로 정리한 결과.
 *
 * 공고 상세 화면은 원문 글자 대신 이 정리를 보여 준다. 비어 있어도 되는 컬럼이라 기존 행에 영향이 없다
 * (매일 수집과 sirsoft-jobfit:summarize-internships 명령이 채운다).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jobfit_internships', function (Blueprint $table) {
            $table->json('content_summary')->nullable()->after('content_status')->comment('공고 내용 AI 정리 결과 (모집 분야·자격·근무 조건·일정·제출 서류 등)');
            $table->timestamp('content_summary_at')->nullable()->after('content_summary')->comment('AI 정리를 마친 시각');
            $table->string('content_summary_status', 20)->nullable()->after('content_summary_at')->comment('AI 정리 결과 (ok/failed/refused/empty)');
            $table->string('content_summary_model', 60)->nullable()->after('content_summary_status')->comment('정리에 쓴 Claude 모델');
        });
    }

    public function down(): void
    {
        Schema::table('jobfit_internships', function (Blueprint $table) {
            $table->dropColumn(['content_summary', 'content_summary_at', 'content_summary_status', 'content_summary_model']);
        });
    }
};
