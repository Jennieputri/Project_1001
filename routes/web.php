<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LearningReportController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\QuestionController;
use App\Http\Controllers\Admin\QuestionTemplateController;
use App\Http\Controllers\Admin\RoomDataController;
use App\Http\Controllers\Admin\RoomPageController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Player\JoinController;
use App\Http\Controllers\Player\OpenRoomController;
use App\Http\Controllers\Player\PlayDataController;
use App\Http\Controllers\Player\PlayPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [JoinController::class, 'show'])->name('home');
Route::get('/join/{code}', [JoinController::class, 'show'])->where('code', '[0-9]{6,7}')->name('join');

Route::middleware('player')->name('player.')->group(function (): void
{
    Route::get('/lobby', [PlayPageController::class, 'lobby'])->name('lobby');
    Route::get('/play', [PlayPageController::class, 'play'])->name('play');
    Route::get('/result', [PlayPageController::class, 'result'])->name('result');
    Route::post('/leave', [JoinController::class, 'leave'])->name('leave');
});

Route::prefix('admin')->name('admin.')->group(function (): void
{
    Route::middleware('guest')->group(function (): void
    {
        Route::get('/login', [LoginController::class, 'create'])->name('login');
        Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    });

    Route::middleware(['auth', 'auth.session'])->group(function (): void
    {
        Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('/questions', [QuestionTemplateController::class, 'page'])->name('templates.index');
        Route::get('/questions/{template}', [QuestionController::class, 'page'])->whereNumber('template')->name('templates.show');
        Route::get('/report', [LearningReportController::class, 'page'])->name('report');
        Route::get('/rooms/{room}', [RoomPageController::class, 'show'])->name('rooms.show');
        Route::get('/rooms/{room}/export', [RoomPageController::class, 'export'])->middleware('throttle:export')->name('rooms.export');
        Route::get('/users', [UserController::class, 'page'])->can('manage-users')->name('users.index');
    });
});

Route::prefix('ajax')->middleware('data.guard')->name('ajax.')->group(function (): void
{
    Route::post('/join', [JoinController::class, 'store'])->middleware('throttle:join')->name('join');
    Route::get('/open-rooms', OpenRoomController::class)->middleware('throttle:open-rooms')->name('open-rooms');

    Route::middleware(['player', 'throttle:data'])->group(function (): void
    {
        Route::get('/lobby', [PlayDataController::class, 'lobby'])->name('lobby');
        Route::post('/question', [PlayDataController::class, 'question'])->name('question');
        Route::post('/answer', [PlayDataController::class, 'answer'])->name('answer');
        Route::get('/standing', [PlayDataController::class, 'standing'])->name('standing');
    });

    Route::middleware(['auth', 'auth.session', 'throttle:data'])->prefix('admin')->name('admin.')->group(function (): void
    {
        Route::get('/rooms', [RoomDataController::class, 'index'])->name('rooms.index');
        Route::post('/rooms', [RoomDataController::class, 'store'])->name('rooms.store');
        Route::post('/rooms/{room}/start', [RoomDataController::class, 'start'])->name('rooms.start');
        Route::post('/rooms/{room}/finish', [RoomDataController::class, 'finish'])->name('rooms.finish');
        Route::delete('/rooms/{room}', [RoomDataController::class, 'destroy'])->name('rooms.destroy');
        Route::get('/rooms/{room}/monitor', [RoomDataController::class, 'monitor'])->name('rooms.monitor');

        Route::get('/report', [LearningReportController::class, 'show'])->name('report');

        Route::get('/templates', [QuestionTemplateController::class, 'index'])->name('templates.index');
        Route::post('/templates', [QuestionTemplateController::class, 'store'])->name('templates.store');
        Route::put('/templates/{template}', [QuestionTemplateController::class, 'update'])->name('templates.update');
        Route::delete('/templates/{template}', [QuestionTemplateController::class, 'destroy'])->name('templates.destroy');
        Route::get('/templates/{template}/questions', [QuestionController::class, 'index'])->name('questions.index');
        Route::post('/templates/{template}/questions', [QuestionController::class, 'store'])->name('questions.store');

        Route::put('/questions/{question}', [QuestionController::class, 'update'])->name('questions.update');
        Route::delete('/questions/{question}', [QuestionController::class, 'destroy'])->name('questions.destroy');

        Route::middleware('can:manage-users')->group(function (): void
        {
            Route::get('/users', [UserController::class, 'index'])->name('users.index');
            Route::post('/users', [UserController::class, 'store'])->name('users.store');
            Route::put('/users/{user:username}', [UserController::class, 'update'])->name('users.update');
            Route::delete('/users/{user:username}', [UserController::class, 'destroy'])->name('users.destroy');
        });
    });
});
