<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 디딤돌 AI 자기상태표 저장소.
 *
 * 분석 엔진(didimdol-ai)은 무상태라 사용자 기록은 G7 이 갖고, 분석할 때마다 엔진에 보낸다.
 * - jobfit_didimdol_states: 기본 정보(학적·분야·주당 시간)·코치 톤·목표 (회원당 1건)
 * - jobfit_experience_cards: 경험 카드와 목표 기준 근거 판정 결과
 * - jobfit_checkins: 주간 체크인 (회원·주당 1건)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jobfit_didimdol_states', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('디딤돌 상태 고유번호');
            $table->foreignId('user_id')->unique()->comment('사용자 고유번호')->constrained('users');
            $table->json('profile')->nullable()->comment('기본 정보 (학적 상태·관심 분야·지역·주당 시간 등, 엔진 ProfileIn 형식)');
            $table->string('coach_tone', 20)->default('balanced')->comment('코치 톤 (praise·balanced·direct)');
            $table->json('goal')->nullable()->comment('목표 (목표 문장·분야·남은 주·고정한 공고, 엔진 GoalIn 형식)');
            $table->date('goal_set_at')->nullable()->comment('목표를 저장한 날짜 (남은 주 계산 기준)');
            $table->timestamps();
        });

        Schema::create('jobfit_experience_cards', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('경험 카드 고유번호');
            $table->foreignId('user_id')->comment('사용자 고유번호')->constrained('users');
            $table->string('card_key', 40)->comment('화면이 만든 카드 식별자');
            $table->string('kind', 20)->comment('경험 유형 (수업·학부연구생·인턴 등)');
            $table->string('title', 60)->comment('카드 제목');
            $table->text('actions')->comment('내가 한 행동');
            $table->string('role', 100)->nullable()->comment('역할');
            $table->string('period', 60)->nullable()->comment('기간');
            $table->json('tools')->nullable()->comment('사용한 도구 목록');
            $table->text('outcome')->nullable()->comment('결과');
            $table->text('learned')->nullable()->comment('배운 점');
            $table->json('evidences')->nullable()->comment('목표 요구 항목별 근거 판정 (엔진 /v1/judge 결과)');
            $table->string('evidence_goal', 64)->nullable()->comment('근거를 판정한 목표의 서명 (목표가 바뀌면 다시 판정)');
            $table->timestamps();
            $table->unique(['user_id', 'card_key']);
        });

        Schema::create('jobfit_checkins', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('주간 체크인 고유번호');
            $table->foreignId('user_id')->comment('사용자 고유번호')->constrained('users');
            $table->string('week', 10)->comment('ISO 주 (예: 2026-W47, 사이트 시간대 기준)');
            $table->json('self_ratings')->comment('6축 자기평가 (1~5)');
            $table->json('milestones')->nullable()->comment('지난주 할 일 결과');
            $table->decimal('hours_spent', 4, 1)->nullable()->comment('이번 주에 쓴 시간');
            $table->unsignedTinyInteger('condition')->nullable()->comment('컨디션 1~5 (본인만, 진로 점수에 쓰지 않음)');
            $table->boolean('missed_previous_week')->default(false)->comment('지난주 체크인을 건너뛰었는지');
            $table->timestamps();
            $table->unique(['user_id', 'week']);
        });

        if (DB::getDriverName() === 'mysql') {
            Schema::table('jobfit_didimdol_states', fn (Blueprint $table) => $table->comment('디딤돌 AI 자기상태표 기본 정보·목표 (회원당 1건)'));
            Schema::table('jobfit_experience_cards', fn (Blueprint $table) => $table->comment('디딤돌 AI 경험 카드'));
            Schema::table('jobfit_checkins', fn (Blueprint $table) => $table->comment('디딤돌 AI 주간 체크인'));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('jobfit_checkins');
        Schema::dropIfExists('jobfit_experience_cards');
        Schema::dropIfExists('jobfit_didimdol_states');
    }
};
