<?php

namespace App\Providers;

use App\Services\Curriculum\CurriculumExtractor;
use App\Services\Curriculum\GeminiCurriculumExtractor;
use App\Services\Documents\DocumentProcessRunner;
use App\Services\Documents\DocumentReader;
use App\Services\Documents\DocumentReaderContract;
use App\Services\Documents\SymfonyDocumentProcessRunner;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(DocumentReaderContract::class, DocumentReader::class);
        $this->app->bind(DocumentProcessRunner::class, SymfonyDocumentProcessRunner::class);
        $this->app->bind(CurriculumExtractor::class, GeminiCurriculumExtractor::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
