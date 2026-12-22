<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CurriculumImportRow extends Model
{
    use HasFactory;

    protected $fillable = [
        'import_id', 'strand', 'sub_strand', 'type', 'parent_code',
        'code', 'description', 'source_page', 'status', 'problems',
    ];

    public function import()
    {
        return $this->belongsTo(CurriculumImport::class, 'import_id');
    }
}
