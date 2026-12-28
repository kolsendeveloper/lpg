<?php

namespace App\Services\Curriculum;

use App\Models\CurriculumImport;
use App\Models\CurriculumImportRow;
use Illuminate\Support\Collection;

class CurriculumValidator
{
    public function validate(CurriculumImport $import): void
    {
        $rows = $import->rows()->orderBy('id')->get();
        $existingCodes = $import->curriculum->items()
            ->pluck('code')
            ->map(fn (string $code) => mb_strtoupper($code))
            ->all();

        $codeCounts = $rows
            ->filter(fn (CurriculumImportRow $row) => $row->status !== 'rejected' && filled($row->code))
            ->countBy(fn (CurriculumImportRow $row) => mb_strtoupper((string) $row->code));
        $allCodes = array_merge(
            $existingCodes,
            $rows->where('status', '!=', 'rejected')
                ->pluck('code')
                ->filter()
                ->map(fn (string $code) => mb_strtoupper($code))
                ->all()
        );
        $numberGaps = $this->numberingGaps($rows->where('status', '!=', 'rejected'));

        foreach ($rows as $row) {
            $problems = $this->problemsForRow($import, $row, $codeCounts, $allCodes, $existingCodes, $numberGaps);
            $row->update(['problems' => $problems ? implode('; ', array_unique($problems)) : null]);
        }

        $pages = $import->pages()->orderBy('page_number')->get();
        foreach ($pages as $page) {
            $rowCount = $rows->where('source_page', $page->page_number)->count();
            $page->update([
                'row_count' => $rowCount,
                'problems' => $rowCount === 0 ? 'No curriculum rows extracted from this page; verify the source manually.' : null,
            ]);
        }

        $import->update([
            'status' => 'review',
            'notes' => sprintf(
                'Extraction complete: %d rows, %d rows need attention, %d pages had no extracted rows.',
                $rows->count(),
                $rows->filter(fn (CurriculumImportRow $row) => filled($row->problems))->count(),
                $pages->where('row_count', 0)->count()
            ),
        ]);
    }

    /**
     * @param  Collection<int, int>  $codeCounts
     * @param  list<string>  $allCodes
     * @param  list<string>  $existingCodes
     * @param  array<string, list<int>>  $numberGaps
     * @return list<string>
     */
    private function problemsForRow(
        CurriculumImport $import,
        CurriculumImportRow $row,
        Collection $codeCounts,
        array $allCodes,
        array $existingCodes,
        array $numberGaps
    ): array {
        $problems = [];
        $code = trim((string) $row->code);
        $upperCode = mb_strtoupper($code);

        if (blank($row->strand)) {
            $problems[] = 'strand is empty';
        }
        if (! preg_match('/^[A-Z0-9]+(?:[.-][A-Z0-9]+)*$/i', $code)) {
            $problems[] = 'code does not match the supported general code format';
        }
        if (! in_array(mb_strtolower((string) $row->type), ['indicator', 'learning outcome'], true)) {
            $problems[] = 'type must be indicator or learning outcome';
        }
        if (blank($row->description)) {
            $problems[] = 'description is empty';
        }
        if ($row->source_page === null
            || $row->source_page < $import->page_start
            || $row->source_page > ($import->page_end ?? $import->page_start)) {
            $problems[] = 'source_page is missing or outside the selected page range';
        }
        if (($codeCounts->get($upperCode, 0) > 1) || in_array($upperCode, $existingCodes, true)) {
            $problems[] = 'duplicate code in this import or curriculum';
        }
        if (filled($row->parent_code) && ! in_array(mb_strtoupper($row->parent_code), $allCodes, true)) {
            $problems[] = 'parent_code does not match an imported or existing curriculum item';
        }

        foreach ($numberGaps[$upperCode] ?? [] as $gap) {
            $problems[] = "numbering gap: missing sequence {$gap}";
        }

        return $problems;
    }

    /**
     * @param  Collection<int, CurriculumImportRow>  $rows
     * @return array<string, list<int>>
     */
    private function numberingGaps(Collection $rows): array
    {
        $groups = [];
        foreach ($rows as $row) {
            $parts = preg_split('/[.-]/', (string) $row->code) ?: [];
            $last = array_pop($parts);
            if ($parts === [] || ! ctype_digit((string) $last)) {
                continue;
            }

            $prefix = implode('.', $parts);
            $groups[$prefix][(int) $last][] = mb_strtoupper((string) $row->code);
        }

        $gaps = [];
        foreach ($groups as $numbers) {
            $present = array_keys($numbers);
            sort($present);
            if (count($present) < 2) {
                continue;
            }

            for ($number = min($present); $number < max($present); $number++) {
                if (! isset($numbers[$number])) {
                    $next = $number + 1;
                    while ($next <= max($present) && ! isset($numbers[$next])) {
                        $next++;
                    }
                    foreach ($numbers[$next] ?? [] as $code) {
                        $gaps[$code][] = $number;
                    }
                }
            }
        }

        return $gaps;
    }
}
