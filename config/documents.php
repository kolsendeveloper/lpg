<?php

return [
    'pdfinfo_binary' => env('PDFINFO_BINARY', 'pdfinfo'),
    'pdftotext_binary' => env('PDFTOTEXT_BINARY', 'pdftotext'),
    'pdftoppm_binary' => env('PDFTOPPM_BINARY', 'pdftoppm'),
    'libreoffice_binary' => env('LIBREOFFICE_BINARY', 'soffice'),
    'minimum_pdf_text_characters' => (int) env('PDF_MINIMUM_TEXT_CHARACTERS', 40),
    'max_upload_kilobytes' => (int) env('DOCUMENT_MAX_UPLOAD_KILOBYTES', 51200),
    'pages_per_chunk' => 15,
    'maximum_pdf_pages' => 2000,
];
