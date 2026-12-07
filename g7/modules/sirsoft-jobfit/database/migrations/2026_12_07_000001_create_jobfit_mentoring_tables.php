<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 멘토링 미팅룸 — 멘토링 게시판 질문 하나에 미팅룸 하나
 *
 * 질문 글(sirsoft-board mentoring 게시판)에서 멘티와 멘토가 일정을 정하고, 정한 시간에 둘만 미팅룸에 들어가 채팅한다.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jobfit_mentoring_rooms', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('미팅룸 고유번호');
            $table->unsignedBigInteger('post_id')->unique()->comment('멘토링 게시판 질문 글 고유번호 (sirsoft-board board_posts.id)');
            $table->foreignId('mentee_user_id')->comment('멘티(질문 작성자) 회원 고유번호')->constrained('users');
            $table->foreignId('mentor_user_id')->nullable()->comment('일정이 정해진 멘토 회원 고유번호 (정해지기 전에는 null)')->constrained('users');
            $table->string('status', 20)->default('scheduling')->comment('상태 (scheduling 일정 조율 중 / confirmed 일정 확정)');
            $table->dateTime('scheduled_at')->nullable()->comment('확정된 미팅 시작 시각 (UTC)');
            $table->unsignedSmallInteger('duration_minutes')->default(60)->comment('미팅 길이(분)');
            $table->timestamps();

            $table->index(['mentor_user_id', 'scheduled_at'], 'jobfit_mentoring_rooms_mentor_scheduled_index');
        });

        Schema::create('jobfit_mentoring_slots', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('일정 제안 고유번호');
            $table->foreignId('room_id')->comment('미팅룸 고유번호')->constrained('jobfit_mentoring_rooms');
            $table->foreignId('proposed_by')->comment('제안한 회원 고유번호')->constrained('users');
            $table->string('proposer_role', 10)->comment('제안한 쪽 (mentee/mentor)');
            $table->dateTime('starts_at')->comment('제안한 시작 시각 (UTC)');
            $table->string('status', 20)->default('proposed')->comment('상태 (proposed 제안 / accepted 수락 / declined 거절 / withdrawn 철회)');
            $table->foreignId('responded_by')->nullable()->comment('수락·거절한 회원 고유번호')->constrained('users');
            $table->timestamps();

            $table->index(['room_id', 'status'], 'jobfit_mentoring_slots_room_status_index');
        });

        Schema::create('jobfit_mentoring_messages', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('채팅 메시지 고유번호');
            $table->foreignId('room_id')->comment('미팅룸 고유번호')->constrained('jobfit_mentoring_rooms');
            $table->foreignId('user_id')->comment('보낸 회원 고유번호')->constrained('users');
            $table->string('body', 1000)->comment('메시지 내용 (500자 이내)');
            $table->timestamp('created_at')->nullable()->comment('보낸 시각');

            $table->index(['room_id', 'id'], 'jobfit_mentoring_messages_room_id_index');
        });

        if (DB::getDriverName() === 'mysql') {
            Schema::table('jobfit_mentoring_rooms', fn (Blueprint $table) => $table->comment('멘토링 미팅룸 (질문 글 하나에 하나)'));
            Schema::table('jobfit_mentoring_slots', fn (Blueprint $table) => $table->comment('멘토링 일정 제안'));
            Schema::table('jobfit_mentoring_messages', fn (Blueprint $table) => $table->comment('멘토링 미팅룸 채팅 메시지'));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('jobfit_mentoring_messages');
        Schema::dropIfExists('jobfit_mentoring_slots');
        Schema::dropIfExists('jobfit_mentoring_rooms');
    }
};
