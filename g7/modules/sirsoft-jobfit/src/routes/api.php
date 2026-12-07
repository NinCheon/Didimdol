<?php

use Illuminate\Support\Facades\Route;
use Modules\Sirsoft\Jobfit\Http\Controllers\Admin\InternshipAdminController;
use Modules\Sirsoft\Jobfit\Http\Controllers\Auth\EmailAvailabilityController;
use Modules\Sirsoft\Jobfit\Http\Controllers\User\InternshipController;
use Modules\Sirsoft\Jobfit\Http\Controllers\User\JobfitProfileController;
use Modules\Sirsoft\Jobfit\Http\Controllers\User\MentoringController;
use Modules\Sirsoft\Jobfit\Http\Controllers\User\PortfolioController;
use Modules\Sirsoft\Jobfit\Http\Controllers\User\TrendController;

/*
| 주의: ModuleRouteServiceProvider 가 prefix 를 자동 적용한다.
| - URL prefix: 'api/modules/sirsoft-jobfit'
| - Name prefix: 'api.modules.sirsoft-jobfit.'
*/

Route::prefix('me/jobfit')
    ->middleware(['auth:sanctum', 'throttle:60,1'])
    ->name('me.jobfit.')
    ->group(function () {
        Route::get('/profile', [JobfitProfileController::class, 'show'])->name('profile.show');
        Route::put('/profile', [JobfitProfileController::class, 'update'])->name('profile.update');
        Route::get('/matches', [JobfitProfileController::class, 'matches'])->name('matches.index');
        Route::get('/portfolio', [PortfolioController::class, 'show'])->name('portfolio.show');
        Route::delete('/portfolio', [PortfolioController::class, 'destroy'])->name('portfolio.destroy');
    });

// 포트폴리오 AI 정리 — 건마다 비용이 들어 회원당 횟수를 따로 묶는다 (위 그룹의 분당 60회와 별개)
Route::post('me/jobfit/portfolio', [PortfolioController::class, 'analyze'])
    ->middleware(['auth:sanctum', 'throttle:sirsoft-jobfit.portfolio-analyze'])
    ->name('me.jobfit.portfolio.analyze');

// 멘토링 미팅룸 — 질문 글({post})에서 일정을 정하고, 정한 시간에 멘티·멘토 두 사람만 들어가 채팅한다
Route::prefix('mentoring/posts/{post}/room')
    ->whereNumber('post')
    ->middleware(['auth:sanctum', 'throttle:120,1'])
    ->name('mentoring.room.')
    ->group(function () {
        Route::get('/', [MentoringController::class, 'show'])->name('show');
        Route::post('/slots', [MentoringController::class, 'propose'])->middleware('throttle:sirsoft-jobfit.mentoring-propose')->name('slots.store');
        Route::post('/slots/{slot}/accept', [MentoringController::class, 'accept'])->whereNumber('slot')->name('slots.accept');
        Route::post('/slots/{slot}/decline', [MentoringController::class, 'decline'])->whereNumber('slot')->name('slots.decline');
        Route::post('/cancel', [MentoringController::class, 'cancel'])->name('cancel');
        Route::get('/enter', [MentoringController::class, 'enter'])->name('enter');
        Route::post('/sync', [MentoringController::class, 'sync'])->withoutMiddleware('throttle:120,1')->middleware('throttle:sirsoft-jobfit.mentoring-sync')->name('sync');
        Route::post('/messages', [MentoringController::class, 'message'])->middleware('throttle:sirsoft-jobfit.mentoring-message')->name('messages.store');
    });

// 회원가입 이메일 중복 확인 (공개) — 가입 여부를 알려 주는 주소라 IP 당 횟수를 작게 묶는다
Route::post('auth/email-availability', [EmailAvailabilityController::class, 'check'])
    ->middleware('throttle:sirsoft-jobfit.email-availability')
    ->name('auth.email-availability');

// 정출연 채용 트렌드 (공개 — 홈 배너) · 맞춤 학습 추천 (로그인 — 회원당 AI 비용이 들어 따로 묶는다)
Route::get('trends/latest', [TrendController::class, 'latest'])->middleware('throttle:120,1')->name('trends.latest');
Route::get('me/jobfit/learning', [TrendController::class, 'learning'])
    ->middleware(['auth:sanctum', 'throttle:sirsoft-jobfit.learning'])
    ->name('me.jobfit.learning');

// 정부출연연구기관 인턴 공고 (공개)
Route::prefix('internships')
    ->middleware(['throttle:120,1'])
    ->name('internships.')
    ->group(function () {
        Route::get('/', [InternshipController::class, 'index'])->name('index');
        Route::get('/{id}', [InternshipController::class, 'show'])->whereNumber('id')->name('show');
    });

// 정부출연연구기관 인턴 공고 관리 (관리자)
Route::prefix('admin/internships')
    ->middleware(['auth:sanctum', 'throttle:600,1'])
    ->name('admin.internships.')
    ->group(function () {
        Route::get('/', [InternshipAdminController::class, 'index'])
            ->middleware('permission:admin,sirsoft-jobfit.internships.read')
            ->name('index');
        // 정적 경로는 /{internship} 보다 먼저 등록
        Route::post('/collect', [InternshipAdminController::class, 'collect'])
            ->middleware(['permission:admin,sirsoft-jobfit.internships.update', 'throttle:6,1'])
            ->name('collect');
        Route::put('/settings', [InternshipAdminController::class, 'updateSettings'])
            ->middleware('permission:admin,sirsoft-jobfit.internships.update')
            ->name('settings.update');
        Route::patch('/{internship}', [InternshipAdminController::class, 'update'])
            ->whereNumber('internship')
            ->middleware('permission:admin,sirsoft-jobfit.internships.update')
            ->name('update');
        Route::delete('/{internship}', [InternshipAdminController::class, 'destroy'])
            ->whereNumber('internship')
            ->middleware('permission:admin,sirsoft-jobfit.internships.delete')
            ->name('destroy');
    });
