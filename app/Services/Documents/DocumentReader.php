<?php

namespace App\Services\Documents;

use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;
use Throwable;
use ZipArchive;

class DocumentReader implements DocumentReaderContract
{
    public function __construct(private DocumentProcessRunner $processRunner) {}

    public function detectFormat(string $path): string
    {
        $this->assertReadable($path);

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Unable to inspect the uploaded document.');
        }

        $signature = fread($handle, 8192) ?: '';
        fclose($handle);

        if (str_starts_with($signature, '%PDF-')) {
            return 'pdf';
        }

        $image = @getimagesize($path);
        if ($image !== false && in_array($image['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return $image['mime'];
        }

        if (str_starts_with($signature, "PK\x03\x04")) {
            $archive = new ZipArchive;
            if ($archive->open($path) === true) {
                try {
                    if ($archive->locateName('word/vbaProject.bin') !== false
                        || $archive->locateName('xl/vbaProject.bin') !== false) {
                        throw new RuntimeException('Macro-enabled Office documents are not accepted.');
                    }
                    if ($archive->locateName('word/document.xml') !== false) {
                        return 'docx';
                    }
                    if ($archive->locateName('xl/workbook.xml') !== false) {
                        return 'xlsx';
                    }
                } finally {
                    $archive->close();
                }
            }

            throw new RuntimeException('The ZIP document is not a supported Word or Excel file.');
        }

        if (str_starts_with($signature, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1")) {
            $contents = file_get_contents($path);
            if ($contents !== false && str_contains($contents, 'WordDocument')) {
                return 'doc';
            }
            if ($contents !== false && (str_contains($contents, 'Workbook') || str_contains($contents, 'Book'))) {
                return 'xls';
            }

            throw new RuntimeException('The legacy Office document type could not be identified.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (in_array($mime, ['text/plain', 'text/csv', 'application/csv', 'text/tab-separated-values'], true)
            && $this->isTextFile($path)) {
            return 'csv';
        }

        throw new RuntimeException('Unsupported document content. Supported formats are PDF, Word, Excel, CSV and JPG/PNG/WebP.');
    }

    public function pdfPageCount(string $path): int
    {
        if ($this->detectFormat($path) !== 'pdf') {
            throw new RuntimeException('The uploaded document is not a PDF.');
        }

        $output = $this->run([(string) config('documents.pdfinfo_binary'), $path]);
        if (! preg_match('/^Pages:\s+(\d+)\s*$/m', $output, $matches)) {
            throw new RuntimeException('Could not read the PDF page count.');
        }

        $pages = (int) $matches[1];
        if ($pages < 1 || $pages > (int) config('documents.maximum_pdf_pages')) {
            throw new RuntimeException('The PDF page count is outside the configured limit.');
        }

        return $pages;
    }

    public function readPdfPage(string $path, int $pageNumber): array
    {
        $pageCount = $this->pdfPageCount($path);
        if ($pageNumber < 1 || $pageNumber > $pageCount) {
            throw new RuntimeException('The requested PDF page is outside the document.');
        }

        $text = $this->run([
            (string) config('documents.pdftotext_binary'),
            '-layout',
            '-f',
            (string) $pageNumber,
            '-l',
            (string) $pageNumber,
            $path,
            '-',
        ]);

        $temporaryDirectory = storage_path('framework/cache/document-reader/'.bin2hex(random_bytes(8)));
        File::ensureDirectoryExists($temporaryDirectory);
        $outputPrefix = $temporaryDirectory.DIRECTORY_SEPARATOR.'page';

        try {
            $this->run([
                (string) config('documents.pdftoppm_binary'),
                '-f',
                (string) $pageNumber,
                '-l',
                (string) $pageNumber,
                '-png',
                '-scale-to',
                '2200',
                '-singlefile',
                $path,
                $outputPrefix,
            ]);

            $imagePath = $outputPrefix.'.png';
            if (! is_file($imagePath)) {
                throw new RuntimeException('PDF page rendering did not create an image.');
            }

            $image = file_get_contents($imagePath);
            if ($image === false) {
                throw new RuntimeException('Could not read the rendered PDF page.');
            }

            $text = trim($text);

            return [
                'page_number' => $pageNumber,
                'text' => $text,
                'image_base64' => base64_encode($image),
                'image_mime_type' => 'image/png',
                'scanned' => mb_strlen($text) < (int) config('documents.minimum_pdf_text_characters'),
            ];
        } finally {
            File::deleteDirectory($temporaryDirectory);
        }
    }

    public function read(string $path): array
    {
        return match ($this->detectFormat($path)) {
            'pdf' => $this->readPdf($path),
            'docx', 'doc' => $this->readWord($path),
            'xlsx', 'xls' => [[
                'page_number' => 1,
                'text' => $this->readSpreadsheet($path),
                'image_base64' => null,
                'image_mime_type' => null,
                'scanned' => false,
            ]],
            'csv' => [[
                'page_number' => 1,
                'text' => $this->readCsv($path),
                'image_base64' => null,
                'image_mime_type' => null,
                'scanned' => false,
            ]],
            'image/jpeg', 'image/png', 'image/webp' => [[
                'page_number' => 1,
                'text' => '',
                'image_base64' => base64_encode((string) file_get_contents($path)),
                'image_mime_type' => $this->detectFormat($path),
                'scanned' => true,
            ]],
            default => throw new RuntimeException('Unsupported document content.'),
        };
    }

    private function readPdf(string $path): array
    {
        $pages = [];
        for ($pageNumber = 1; $pageNumber <= $this->pdfPageCount($path); $pageNumber++) {
            $pages[] = $this->readPdfPage($path, $pageNumber);
        }

        return $pages;
    }

    private function readWord(string $path): array
    {
        $temporaryDirectory = storage_path('framework/cache/document-reader/'.bin2hex(random_bytes(8)));
        File::ensureDirectoryExists($temporaryDirectory);
        $profileDirectory = $temporaryDirectory.DIRECTORY_SEPARATOR.'lo-profile';
        $profileUri = 'file:///'.str_replace('\\', '/', ltrim($profileDirectory, '\\/'));

        try {
            $this->run([
                (string) config('documents.libreoffice_binary'),
                '-env:UserInstallation='.$profileUri,
                '--headless',
                '--convert-to',
                'pdf',
                '--outdir',
                $temporaryDirectory,
                $path,
            ], 120);

            $pdfPath = $temporaryDirectory.DIRECTORY_SEPARATOR.pathinfo($path, PATHINFO_FILENAME).'.pdf';
            if (! is_file($pdfPath)) {
                throw new RuntimeException('LibreOffice did not create a PDF from the Word document.');
            }

            return $this->readPdf($pdfPath);
        } finally {
            File::deleteDirectory($temporaryDirectory);
        }
    }

    private function readSpreadsheet(string $path): string
    {
        try {
            $reader = IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            $workbook = $reader->load($path);
        } catch (Throwable $exception) {
            throw new RuntimeException('The Excel document could not be read.', previous: $exception);
        }

        $output = [];
        foreach ($workbook->getAllSheets() as $sheet) {
            $output[] = '## Sheet: '.$sheet->getTitle();
            $lastRow = $sheet->getHighestDataRow();
            $lastColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

            for ($row = 1; $row <= $lastRow; $row++) {
                $values = [];
                for ($column = 1; $column <= $lastColumn; $column++) {
                    $value = $sheet->getCell(Coordinate::stringFromColumnIndex($column).$row)->getValue();
                    $values[] = str_replace(["\t", "\r", "\n"], ' ', (string) ($value ?? ''));
                }
                $output[] = implode("\t", $values);
            }
        }

        $workbook->disconnectWorksheets();

        return implode("\n", $output);
    }

    private function readCsv(string $path): string
    {
        $stream = fopen($path, 'rb');
        if ($stream === false) {
            throw new RuntimeException('The CSV document could not be opened.');
        }

        try {
            $lines = [];
            while (($row = fgetcsv($stream, escape: '')) !== false) {
                $lines[] = implode("\t", array_map(
                    fn ($value) => str_replace(["\t", "\r", "\n"], ' ', (string) $value),
                    $row
                ));
            }
        } finally {
            fclose($stream);
        }

        return implode("\n", $lines);
    }

    private function isTextFile(string $path): bool
    {
        $contents = file_get_contents($path);

        return $contents !== false
            && ! str_contains($contents, "\0")
            && mb_check_encoding($contents, 'UTF-8');
    }

    private function assertReadable(string $path): void
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('The document is missing or unreadable.');
        }

        if (filesize($path) > (int) config('documents.max_upload_kilobytes') * 1024) {
            throw new RuntimeException('The document exceeds the configured size limit.');
        }
    }

    /**
     * @param  list<string>  $command
     */
    private function run(array $command, int $timeout = 60): string
    {
        return $this->processRunner->run($command, $timeout);
    }
}
