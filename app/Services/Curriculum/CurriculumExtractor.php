<?php

namespace App\Services\Curriculum;

use App\Models\Curriculum;

interface CurriculumExtractor
{
    /**
     * @param  list<array{page_number: int, text: string, image_base64: string, image_mime_type: string, scanned: bool, extract: bool}>  $pages
     * @return list<array{strand: ?string, sub_strand: ?string, type: ?string, parent_code: ?string, code: ?string, description: ?string, source_page: mixed}>
     */
    public function extract(Curriculum $curriculum, array $pages): array;
}
