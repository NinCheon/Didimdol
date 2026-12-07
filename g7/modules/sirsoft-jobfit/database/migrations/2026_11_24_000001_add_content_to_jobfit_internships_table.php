<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 공고 원문 내용 — 상세 페이지 본문과 첨부 파일(PDF·HWP·HWPX·DOCX·ZIP) 글자.
 *
 * 디딤돌 AI 엔진(/v1/postings/read)이 기관 홈페이지에서 읽어 오고, 학력 요건·마감일·지원 대상 판정과
 * 공고 상세 화면에 쓴다. 비어 있어도 되는 컬럼이라 기존 행에 영향이 없다 (다음 수집·읽기 명령이 채운다).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jobfit_internships', function (Blueprint $table) {
            $table->longText('content_text')->nullable()->after('original_url')->comment('공고 상세 페이지 본문 글자');
            $table->json('attachments')->nullable()->after('content_text')->comment('첨부 파일 목록과 글자 [{name,url,ext,status,text}]');
            $table->timestamp('content_read_at')->nullable()->after('attachments')->comment('원문을 읽은 시각');
            $table->string('content_status', 20)->nullable()->after('content_read_at')->comment('원문 읽기 결과 (ok/robots/failed/unavailable)');
        });
    }

    public function down(): void
    {
        Schema::table('jobfit_internships', function (Blueprint $table) {
            $table->dropColumn(['content_text', 'attachments', 'content_read_at', 'content_status']);
        });
    }
};
