<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jobfit_rest_notes', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('응원 메모 고유번호');
            $table->foreignId('user_id')->comment('작성 회원 고유번호 (화면에는 공개하지 않음 — 관리용)')->constrained('users');
            $table->string('message', 100)->comment('응원 메시지 (60자 이내)');
            $table->string('status', 20)->default('visible')->comment('공개 상태 (visible/hidden)');
            $table->timestamps();

            $table->index(['status', 'id'], 'jobfit_rest_notes_status_id_index');
        });

        if (DB::getDriverName() === 'mysql') {
            Schema::table('jobfit_rest_notes', function (Blueprint $table) {
                $table->comment('메타버스 쉼터 응원 나무 메모');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('jobfit_rest_notes');
    }
};
