<?php

use Illuminate\Support\Facades\Route;
use Plugins\Sirsoft\SocialLogin\Http\Controllers\Api\SocialAccountController;
use Plugins\Sirsoft\SocialLogin\Http\Controllers\Api\SocialAdminController;
use Plugins\Sirsoft\SocialLogin\Http\Controllers\Api\SocialSessionController;

/*
| PluginRouteServiceProvider 가 prefix 를 붙인다: /api/plugins/sirsoft-social_login/...
*/

// 간편 로그인 결과 화면 (비로그인)
Route::middleware('throttle:sirsoft-social_login.flow')->group(function () {
    Route::post('/session', [SocialSessionController::class, 'exchange'])->name('session.exchange');
    Route::post('/signup/preview', [SocialSessionController::class, 'preview'])->name('signup.preview');
    Route::post('/signup', [SocialSessionController::class, 'signup'])->name('signup.store');
});

// 마이페이지 — 내 연결 (로그인한 본인)
Route::prefix('accounts')->middleware(['auth:sanctum', 'throttle:sirsoft-social_login.account'])->name('accounts.')->group(function () {
    Route::get('/', [SocialAccountController::class, 'index'])->name('index');
    Route::post('/{provider}/link', [SocialAccountController::class, 'link'])->whereIn('provider', ['kakao', 'google'])->name('link');
    Route::delete('/{provider}', [SocialAccountController::class, 'destroy'])->whereIn('provider', ['kakao', 'google'])->name('destroy');
});

// 관리자 설정 화면 — 준비 상태 (플러그인 설정 권한)
Route::get('/admin/status', [SocialAdminController::class, 'status'])
    ->middleware(['auth:sanctum', 'permission:admin,core.plugins.update', 'throttle:sirsoft-social_login.account'])
    ->name('admin.status');
