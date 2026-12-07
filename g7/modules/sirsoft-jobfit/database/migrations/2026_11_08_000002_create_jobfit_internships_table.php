<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jobfit_internships', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('출연연 인턴 공고 고유번호');
            $table->string('source', 20)->comment('수집원 (institute = 기관 홈페이지 채용 게시판)');
            $table->string('source_key', 64)->comment('수집원 안의 공고 식별자 (기관코드:게시물번호)');
            $table->string('institute_code', 20)->nullable()->comment('기관 코드 (예: etri)');
            $table->string('institute_name', 100)->comment('기관명');
            $table->string('title', 300)->comment('공고 제목');
            $table->string('category', 20)->comment('공고 구분 (research/experience/admin)');
            $table->json('fields')->nullable()->comment('관련 분야 키 (기관 기준)');
            $table->json('targets')->nullable()->comment('지원 대상 키 (enrolled/expected/graduate, 원문에서 확인된 것만)');
            $table->string('region', 50)->nullable()->comment('근무 지역 (기관 소재지)');
            $table->date('posted_on')->comment('게시일');
            $table->date('apply_start_on')->nullable()->comment('접수 시작일');
            $table->date('apply_end_on')->nullable()->comment('접수 마감일');
            $table->string('deadline_origin', 20)->nullable()->comment('마감일 출처 (list/title/page/manual)');
            $table->string('source_url', 500)->comment('기관 사이트 공고 주소');
            $table->string('original_url', 500)->nullable()->comment('별도 원문 주소 (없으면 공고 주소가 원문)');
            $table->string('status', 20)->default('pending')->comment('공개 상태 (pending/published/hidden)');
            $table->timestamp('detail_checked_at')->nullable()->comment('원문 확인 시각');
            $table->timestamps();

            $table->unique(['source', 'source_key'], 'jobfit_internships_source_unique');
            $table->index(['status', 'apply_end_on'], 'jobfit_internships_status_end_index');
            $table->index(['status', 'posted_on'], 'jobfit_internships_status_posted_index');
        });

        if (DB::getDriverName() === 'mysql') {
            Schema::table('jobfit_internships', function (Blueprint $table) {
                $table->comment('출연연 인턴 공고 (수집)');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('jobfit_internships');
    }
};
