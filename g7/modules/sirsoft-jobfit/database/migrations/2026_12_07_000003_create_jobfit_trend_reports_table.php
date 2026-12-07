<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 정부출연연구기관 채용 트렌드 분석 — 하루 한 건
 *
 * 매일 모은 공고(기관 게시판·잡알리오)를 집계하고, Claude 가 그 집계와 공고 요약을 읽어 흐름을 정리한다.
 * 홈 배너와 학습 추천이 가장 최근 분석을 쓴다.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jobfit_trend_reports', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('트렌드 분석 고유번호');
            $table->date('report_date')->unique()->comment('분석 날짜 (사이트 시간대)');
            $table->json('stats')->comment('집계 (공고 수·구분·분야·기관·주별 추이·마감 임박)');
            $table->json('analysis')->nullable()->comment('AI 분석 (한 줄 요약·흐름·주목 역량·분야별 메모·누구에게나 맞는 학습 추천)');
            $table->string('status', 20)->default('ready')->comment('상태 (ready AI 분석 포함 / stats_only 집계만)');
            $table->string('model', 60)->nullable()->comment('분석에 쓴 모델');
            $table->timestamp('generated_at')->nullable()->comment('분석한 시각');
            $table->timestamps();
        });

        if (DB::getDriverName() === 'mysql') {
            Schema::table('jobfit_trend_reports', fn (Blueprint $table) => $table->comment('정부출연연구기관 채용 트렌드 분석 (하루 한 건)'));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('jobfit_trend_reports');
    }
};
