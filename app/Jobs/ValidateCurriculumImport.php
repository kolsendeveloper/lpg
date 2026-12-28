<?php

namespace App\Jobs;

use App\Models\CurriculumImport;
use App\Services\Curriculum\CurriculumValidator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ValidateCurriculumImport implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 30];

    public int $timeout = 180;

    public function __construct(public int $importId) {}

    public function handle(CurriculumValidator $validator): void
    {
        $import = CurriculumImport::findOrFail($this->importId);

        if ($import->status !== 'validating') {
            return;
        }

        $validator->validate($import);
    }

    public function failed(?Throwable $exception): void
    {
        CurriculumImport::whereKey($this->importId)->update([
            'status' => 'failed',
            'error_message' => $exception?->getMessage() ?? 'Curriculum validation failed.',
        ]);
    }
}
