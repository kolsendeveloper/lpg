<?php

namespace App\Console\Commands;

use App\Models\Curriculum;
use App\Models\CurriculumImport;
use App\Models\CurriculumImportRow;
use App\Models\CurriculumItem;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('curriculum:import-fake-csv {file : CSV file containing fake curriculum rows} {curriculum_id : Curriculum that will receive valid rows}')]
#[Description('Import fake curriculum_items rows from a CSV and report invalid rows')]
class ImportFakeCurriculumCsv extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $path = (string) $this->argument('file');
        $curriculumId = (int) $this->argument('curriculum_id');

        if (! is_file($path) || ! is_readable($path)) {
            $this->error("CSV file is missing or unreadable: {$path}");

            return self::FAILURE;
        }

        $curriculum = Curriculum::find($curriculumId);
        if (! $curriculum) {
            $this->error("Curriculum {$curriculumId} was not found.");

            return self::FAILURE;
        }

        $stream = fopen($path, 'rb');
        if ($stream === false) {
            $this->error("Could not open CSV file: {$path}");

            return self::FAILURE;
        }

        try {
            $headers = fgetcsv($stream);
            if (! is_array($headers)) {
                $this->error('CSV is empty.');

                return self::FAILURE;
            }

            $headers = array_map(fn ($header) => strtolower(trim((string) $header)), $headers);
            $required = ['strand', 'sub_strand', 'type', 'parent_code', 'code', 'description', 'source_page'];
            $missing = array_values(array_diff($required, $headers));
            if ($missing) {
                $this->error('Missing required CSV columns: '.implode(', ', $missing));

                return self::FAILURE;
            }

            $import = CurriculumImport::create([
                'curriculum_id' => $curriculum->id,
                'file_path' => $path,
                'status' => 'processing',
            ]);

            $valid = 0;
            $invalid = 0;
            $line = 1;

            while (($values = fgetcsv($stream)) !== false) {
                $line++;
                if (count(array_filter($values, fn ($value) => trim((string) $value) !== '')) === 0) {
                    continue;
                }

                $row = array_combine($headers, array_pad($values, count($headers), ''));
                if ($row === false) {
                    $row = array_fill_keys($headers, '');
                }

                $data = [
                    'strand' => trim((string) ($row['strand'] ?? '')),
                    'sub_strand' => trim((string) ($row['sub_strand'] ?? '')) ?: null,
                    'type' => trim((string) ($row['type'] ?? '')),
                    'parent_code' => trim((string) ($row['parent_code'] ?? '')) ?: null,
                    'code' => trim((string) ($row['code'] ?? '')),
                    'description' => trim((string) ($row['description'] ?? '')),
                    'source_page' => trim((string) ($row['source_page'] ?? '')),
                ];

                $problems = [];
                if ($data['strand'] === '') {
                    $problems[] = 'strand is required';
                }
                if (! preg_match('/^TEST\.\d+(?:\.\d+)*$/i', $data['code'])) {
                    $problems[] = 'code must be fake and match TEST.N';
                }
                if (! in_array(strtolower($data['type']), ['indicator', 'learning outcome'], true)) {
                    $problems[] = 'type must be indicator or learning outcome';
                }
                if ($data['description'] === '') {
                    $problems[] = 'description is required';
                }
                if ($data['source_page'] !== '' && (filter_var($data['source_page'], FILTER_VALIDATE_INT) === false || (int) $data['source_page'] < 1)) {
                    $problems[] = 'source_page must be a positive integer';
                }
                if ($data['code'] !== '' && CurriculumItem::where('curriculum_id', $curriculum->id)->where('code', $data['code'])->exists()) {
                    $problems[] = 'code already exists in this curriculum';
                }

                if ($problems) {
                    $invalid++;
                    CurriculumImportRow::create([
                        'import_id' => $import->id,
                        'strand' => $data['strand'] ?: null,
                        'sub_strand' => $data['sub_strand'],
                        'type' => $data['type'] ?: null,
                        'parent_code' => $data['parent_code'],
                        'code' => $data['code'] ?: null,
                        'description' => $data['description'] ?: null,
                        'source_page' => $data['source_page'] !== '' ? (int) $data['source_page'] : null,
                        'status' => 'rejected',
                        'problems' => implode('; ', $problems),
                    ]);
                    $this->warn("Line {$line}: ".implode('; ', $problems));

                    continue;
                }

                CurriculumItem::create([
                    'curriculum_id' => $curriculum->id,
                    'strand' => $data['strand'],
                    'sub_strand' => $data['sub_strand'],
                    'type' => strtolower($data['type']),
                    'parent_code' => $data['parent_code'],
                    'code' => $data['code'],
                    'description' => $data['description'],
                    'source_page' => $data['source_page'] !== '' ? (int) $data['source_page'] : null,
                ]);

                CurriculumImportRow::create([
                    'import_id' => $import->id,
                    'strand' => $data['strand'],
                    'sub_strand' => $data['sub_strand'],
                    'type' => strtolower($data['type']),
                    'parent_code' => $data['parent_code'],
                    'code' => $data['code'],
                    'description' => $data['description'],
                    'source_page' => $data['source_page'] !== '' ? (int) $data['source_page'] : null,
                    'status' => 'approved',
                ]);
                $valid++;
            }

            $import->update([
                'status' => $invalid > 0 ? 'completed_with_errors' : 'completed',
                'notes' => "Imported {$valid} valid row(s); rejected {$invalid} invalid row(s).",
            ]);

            $this->info("Imported {$valid} row(s); rejected {$invalid} row(s).");

            return $invalid > 0 ? self::FAILURE : self::SUCCESS;
        } catch (Throwable $exception) {
            if (isset($import)) {
                $import->update(['status' => 'failed', 'notes' => $exception->getMessage()]);
            }
            $this->error('Import failed: '.$exception->getMessage());

            return self::FAILURE;
        } finally {
            fclose($stream);
        }
    }
}
