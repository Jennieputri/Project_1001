<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LegacyPageController;

Route::match(['GET', 'POST'], '/{legacyPath?}', LegacyPageController::class)
    ->where('legacyPath', '.*')
    ->withoutMiddleware([
        \Illuminate\Cookie\Middleware\EncryptCookies::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
    ]);
