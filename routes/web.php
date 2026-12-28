<?php

use App\Http\Controllers\Admin\CurriculumImportPageController;
use App\Http\Controllers\LessonPlanExportController;
use App\Livewire\Admin\CurriculumImports\Index as CurriculumImportIndex;
use App\Livewire\Admin\CurriculumImports\Review as CurriculumImportReview;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Dashboard;
use App\Livewire\LessonPlans\Editor as LessonPlanEditor;
use App\Livewire\Planning\Setup as PlanningSetup;
use App\Livewire\Profiles\Manager as ProfileManager;
use App\Livewire\Schemes\Editor as SchemeEditor;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check()
    ? redirect()->route('dashboard')
    : redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', Register::class)->name('register');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', function () {
        auth()->logout();
        session()->invalidate();
        session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');

    Route::get('/dashboard', Dashboard::class)->name('dashboard');
    Route::get('/profiles', ProfileManager::class)->name('profiles');
    Route::get('/planning', PlanningSetup::class)->name('planning.setup');
    Route::redirect('/terms/create', '/planning')->name('terms.create');
    Route::get('/schemes', SchemeEditor::class)->name('schemes');
    Route::get('/lesson-plans', LessonPlanEditor::class)->name('lesson-plans');
    Route::get('/lesson-plans/{week}/print', [LessonPlanExportController::class, 'print'])
        ->whereNumber('week')
        ->name('lesson-plans.print');
    Route::get('/lesson-plans/{week}/download', [LessonPlanExportController::class, 'download'])
        ->whereNumber('week')
        ->name('lesson-plans.download');
});

Route::middleware(['auth', 'superadmin'])
    ->prefix('superadmin/curriculum-imports')
    ->name('superadmin.curriculum-imports.')
    ->group(function () {
        Route::get('/', CurriculumImportIndex::class)->name('index');
        Route::get('/{importId}', CurriculumImportReview::class)
            ->whereNumber('importId')
            ->name('review');
        Route::get('/{import}/pages/{pageNumber}', CurriculumImportPageController::class)
            ->whereNumber('pageNumber')
            ->name('pages.show');
    });
