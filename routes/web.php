<?php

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
