<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 없어진 기능의 저장소를 지운다.
 *
 * - 마음돌봄(메타버스 쉼터)은 멘토링 미팅룸으로 옮겼다 → 응원 나무 메모(jobfit_rest_notes)
 * - AI 직무검사·AI 자기상태표는 본인이 주관적으로 적는 기록이라 없앴다. 이제 객관적인 자료(CV·포트폴리오)만 쓴다
 *   → 디딤돌 AI 기록(jobfit_didimdol_states · jobfit_experience_cards · jobfit_checkins), 직무검사 결과 컬럼
 *
 * 이 테이블들은 회원(users)을 외래키로 가리킨다. 정리 리스너를 없앤 뒤에도 남겨 두면 그 회원을 삭제할 때 외래키에 막히므로 함께 지운다.
 * 되돌리면(down) 빈 테이블·컬럼으로 다시 만든다 (지운 기록은 돌아오지 않는다).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('jobfit_checkins');
        Schema::dropIfExists('jobfit_experience_cards');
        Schema::dropIfExists('jobfit_didimdol_states');
        Schema::dropIfExists('jobfit_rest_notes');

        if (Schema::hasColumn('jobfit_user_profiles', 'test_result')) {
            Schema::table('jobfit_user_profiles', function (Blueprint $table) {
                $table->dropColumn(['test_result', 'tested_at']);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('jobfit_user_profiles', 'test_result')) {
            Schema::table('jobfit_user_profiles', function (Blueprint $table) {
                $table->json('test_result')->nullable()->after('next_step')->comment('AI 직무검사 결과 (답 20개·유형별 개수·비율·대표 유형)');
                $table->timestamp('tested_at')->nullable()->after('test_result')->comment('AI 직무검사를 마친 시각');
            });
        }

        if (! Schema::hasTable('jobfit_rest_notes')) {
            Schema::create('jobfit_rest_notes', function (Blueprint $table) {
                $table->bigIncrements('id')->comment('응원 메모 고유번호');
                $table->foreignId('user_id')->comment('작성 회원 고유번호 (화면에는 공개하지 않음 — 관리용)')->constrained('users');
                $table->string('message', 100)->comment('응원 메시지 (60자 이내)');
                $table->string('status', 20)->default('visible')->comment('공개 상태 (visible/hidden)');
                $table->timestamps();
                $table->index(['status', 'id'], 'jobfit_rest_notes_status_id_index');
            });
        }

        if (! Schema::hasTable('jobfit_didimdol_states')) {
            Schema::create('jobfit_didimdol_states', function (Blueprint $table) {
                $table->bigIncrements('id')->comment('디딤돌 상태 고유번호');
                $table->foreignId('user_id')->unique()->comment('사용자 고유번호')->constrained('users');
                $table->json('profile')->nullable()->comment('기본 정보 (엔진 ProfileIn 형식)');
                $table->string('coach_tone', 20)->default('balanced')->comment('코치 톤 (praise·balanced·direct)');
                $table->json('goal')->nullable()->comment('목표 (엔진 GoalIn 형식)');
                $table->date('goal_set_at')->nullable()->comment('목표를 저장한 날짜');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('jobfit_experience_cards')) {
            Schema::create('jobfit_experience_cards', function (Blueprint $table) {
                $table->bigIncrements('id')->comment('경험 카드 고유번호');
                $table->foreignId('user_id')->comment('사용자 고유번호')->constrained('users');
                $table->string('card_key', 40)->comment('화면이 만든 카드 식별자');
                $table->string('kind', 20)->comment('경험 유형');
                $table->string('title', 60)->comment('카드 제목');
                $table->text('actions')->comment('내가 한 행동');
                $table->string('role', 100)->nullable()->comment('역할');
                $table->string('period', 60)->nullable()->comment('기간');
                $table->json('tools')->nullable()->comment('사용한 도구 목록');
                $table->text('outcome')->nullable()->comment('결과');
                $table->text('learned')->nullable()->comment('배운 점');
                $table->json('evidences')->nullable()->comment('목표 요구 항목별 근거 판정');
                $table->string('evidence_goal', 64)->nullable()->comment('근거를 판정한 목표의 서명');
                $table->timestamps();
                $table->unique(['user_id', 'card_key']);
            });
        }

        if (! Schema::hasTable('jobfit_checkins')) {
            Schema::create('jobfit_checkins', function (Blueprint $table) {
                $table->bigIncrements('id')->comment('주간 체크인 고유번호');
                $table->foreignId('user_id')->comment('사용자 고유번호')->constrained('users');
                $table->string('week', 10)->comment('ISO 주');
                $table->json('self_ratings')->comment('6축 자기평가 (1~5)');
                $table->json('milestones')->nullable()->comment('지난주 할 일 결과');
                $table->decimal('hours_spent', 4, 1)->nullable()->comment('이번 주에 쓴 시간');
                $table->unsignedTinyInteger('condition')->nullable()->comment('컨디션 1~5');
                $table->boolean('missed_previous_week')->default(false)->comment('지난주 체크인을 건너뛰었는지');
                $table->timestamps();
                $table->unique(['user_id', 'week']);
            });
        }

        if (DB::getDriverName() === 'mysql') {
            Schema::table('jobfit_rest_notes', fn (Blueprint $table) => $table->comment('메타버스 쉼터 응원 나무 메모'));
            Schema::table('jobfit_didimdol_states', fn (Blueprint $table) => $table->comment('디딤돌 AI 자기상태표 기본 정보·목표 (회원당 1건)'));
            Schema::table('jobfit_experience_cards', fn (Blueprint $table) => $table->comment('디딤돌 AI 경험 카드'));
            Schema::table('jobfit_checkins', fn (Blueprint $table) => $table->comment('디딤돌 AI 주간 체크인'));
        }
    }
};
