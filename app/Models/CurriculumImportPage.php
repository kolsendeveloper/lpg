<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CurriculumImportPage extends Model
{
    protected $fillable = [
        'import_id',
        'page_number',
        'extracted_text',
        'image_path',
        'row_count',
        'status',
        'problems',
        'processed_at',
    ];

    protected function casts(): array
    {
        return ['processed_at' => 'datetime'];
    }

    public function import()
    {
        return $this->belongsTo(CurriculumImport::class, 'import_id');
    }

    public function rows()
    {
        return $this->hasMany(CurriculumImportRow::class, 'import_id', 'import_id')
            ->where('source_page', $this->page_number);
    }
}
