<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ContextController;
use App\Http\Controllers\ModulePlaceholderController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::get('/locale/{locale}', [ContextController::class, 'switchLocale'])
    ->whereIn('locale', ['en', 'hi'])
    ->name('context.locale');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate'])->name('login.attempt');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/dashboard', function () {
        abort_unless(auth()->user()?->can('dashboard.view'), 403);

        return view('dashboard');
    })->name('dashboard');

    Route::post('/context/branch', [ContextController::class, 'switchBranch'])->name('context.branch');
    Route::post('/context/financial-year', [ContextController::class, 'switchFinancialYear'])->name('context.financial-year');

    Route::get('/modules/{module}', [ModulePlaceholderController::class, 'show'])->name('modules.show');
});
