<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jobfit_portfolios', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('포트폴리오 정리 고유번호');
            $table->foreignId('user_id')->unique()->comment('사용자 고유번호')->constrained('users');
            $table->string('github_url', 300)->nullable()->comment('분석한 GitHub 주소');
            $table->string('pdf_name', 255)->nullable()->comment('분석한 PDF 파일 이름 (파일 자체는 저장하지 않음)');
            $table->json('summary')->comment('AI 가 정리한 포트폴리오 (한 줄 소개·요약·기술·경험·강점·키워드)');
            $table->string('model', 60)->comment('정리에 쓴 AI 모델');
            $table->timestamp('analyzed_at')->comment('정리한 시각');
            $table->timestamps();
        });

        if (DB::getDriverName() === 'mysql') {
            Schema::table('jobfit_portfolios', function (Blueprint $table) {
                $table->comment('디딤돌 포트폴리오 정리 결과 (회원당 1건)');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('jobfit_portfolios');
    }
};
