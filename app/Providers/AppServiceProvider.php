<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Curriculum\CurriculumExtractor;
use App\Services\Curriculum\GeminiCurriculumExtractor;
use App\Services\Documents\DocumentProcessRunner;
use App\Services\Documents\DocumentReader;
use App\Services\Documents\DocumentReaderContract;
use App\Services\Documents\SymfonyDocumentProcessRunner;
use App\Services\Generation\GeminiLessonPlanGenerator;
use App\Services\Generation\GeminiSchemeDocumentParser;
use App\Services\Generation\GeminiSchemeTopicSuggester;
use App\Services\Generation\LessonPlanGenerator;
use App\Services\Generation\SchemeDocumentParser;
use App\Services\Generation\SchemeTopicSuggester;
use Illuminate\Support\Facades\Gate;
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
        $this->app->bind(SchemeTopicSuggester::class, GeminiSchemeTopicSuggester::class);
        $this->app->bind(SchemeDocumentParser::class, GeminiSchemeDocumentParser::class);
        $this->app->bind(LessonPlanGenerator::class, GeminiLessonPlanGenerator::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('viewPulse', function (User $user): bool {
            return $user->isSuperadmin();
        });
    }
}
