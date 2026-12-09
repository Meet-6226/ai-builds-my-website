<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\StudioController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'studio.index' : 'login'));
Route::middleware('guest')->group(function () {
    Route::get('/login', [AccountController::class, 'loginForm'])->name('login');
    Route::post('/login', [AccountController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AccountController::class, 'registerForm'])->name('register');
    Route::post('/register', [AccountController::class, 'register'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AccountController::class, 'logout'])->name('logout');
    Route::get('/studio', [StudioController::class, 'index'])->name('studio.index');
    Route::post('/studio', [StudioController::class, 'create'])->middleware('throttle:12,1')->name('studio.create');
    Route::prefix('/studio/{website}')->name('studio.')->group(function () {
        Route::get('/', [StudioController::class, 'show'])->name('show');
        Route::post('/sources', [StudioController::class, 'addSources'])->middleware('throttle:12,1')->name('sources');
        Route::post('/search', [StudioController::class, 'search'])->middleware('throttle:10,1')->name('search');
        Route::post('/review', [StudioController::class, 'review'])->middleware('throttle:10,1')->name('review');
        Route::post('/facts', [StudioController::class, 'facts'])->name('facts');
        Route::post('/generate', [StudioController::class, 'generate'])->middleware('throttle:12,1')->name('generate');
        Route::post('/section/{section}', [StudioController::class, 'section'])->name('section');
        Route::post('/regenerate/{section}', [StudioController::class, 'regenerate'])->middleware('throttle:12,1')->name('regenerate');
        Route::get('/preview', [StudioController::class, 'preview'])->name('preview');
        Route::get('/photo/{source}', [StudioController::class, 'privatePhoto'])->name('photo');
        Route::post('/publish', [StudioController::class, 'publish'])->name('publish');
        Route::post('/unpublish', [StudioController::class, 'unpublish'])->name('unpublish');
    });
});

Route::get('/s/{slug}', [StudioController::class, 'publicPage'])->name('site');
Route::get('/s/{slug}/photo/{source}', [StudioController::class, 'publicPhoto'])->name('site.photo');
