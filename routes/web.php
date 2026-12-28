<?php

use App\Http\Controllers\Admin\CurriculumImportPageController;
use App\Livewire\Admin\CurriculumImports\Index as CurriculumImportIndex;
use App\Livewire\Admin\CurriculumImports\Review as CurriculumImportReview;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Dashboard;
use App\Livewire\Profiles\Manager as ProfileManager;
use App\Livewire\Schemes\Editor as SchemeEditor;
use App\Livewire\Terms\Create as TermCreate;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check()
    ? redirect()->route('dashboard')
    : redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', Register::class)->name('register');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');
    Route::get('/profiles', ProfileManager::class)->name('profiles');
    Route::get('/terms/create', TermCreate::class)->name('terms.create');
    Route::get('/schemes', SchemeEditor::class)->name('schemes');
});

Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/curriculum-imports', CurriculumImportIndex::class)->name('curriculum-imports.index');
        Route::get('/curriculum-imports/{importId}', CurriculumImportReview::class)
            ->whereNumber('importId')
            ->name('curriculum-imports.review');
        Route::get('/curriculum-imports/{import}/pages/{pageNumber}', CurriculumImportPageController::class)
            ->whereNumber('pageNumber')
            ->name('curriculum-imports.pages.show');
    });
