<?php

namespace App\Services\Documents;

interface DocumentReaderContract
{
    public function detectFormat(string $path): string;

    public function pdfPageCount(string $path): int;

    /**
     * @return array{page_number: int, text: string, image_base64: string, image_mime_type: string, scanned: bool}
     */
    public function readPdfPage(string $path, int $pageNumber): array;

    /**
     * @return list<array{page_number: int, text: string, image_base64: string|null, image_mime_type: string|null, scanned: bool}>
     */
    public function read(string $path): array;
}
