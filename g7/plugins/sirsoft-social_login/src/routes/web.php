<?php

use Illuminate\Support\Facades\Route;
use Plugins\Sirsoft\SocialLogin\Http\Controllers\Web\SocialRedirectController;

/*
| PluginRouteServiceProvider 가 prefix 를 붙인다: /plugins/sirsoft-social_login/...
| 제공자 콘솔에 등록하는 Redirect URI 가 /{provider}/callback 이다 — 주소를 바꾸면 콘솔 등록도 바꿔야 한다.
*/

Route::middleware('throttle:sirsoft-social_login.flow')->group(function () {
    Route::get('/{provider}/redirect', [SocialRedirectController::class, 'redirect'])
        ->whereIn('provider', ['kakao', 'google'])
        ->name('redirect');
    Route::get('/{provider}/callback', [SocialRedirectController::class, 'callback'])
        ->whereIn('provider', ['kakao', 'google'])
        ->name('callback');
});
