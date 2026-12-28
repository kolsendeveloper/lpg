<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CurriculumImport extends Model
{
    use HasFactory;

    protected $fillable = [
        'curriculum_id',
        'user_id',
        'file_path',
        'original_filename',
        'status',
        'page_start',
        'page_end',
        'page_count',
        'processed_pages',
        'total_chunks',
        'completed_chunks',
        'notes',
        'error_message',
    ];

    public function curriculum()
    {
        return $this->belongsTo(Curriculum::class);
    }

    public function rows()
    {
        return $this->hasMany(CurriculumImportRow::class, 'import_id');
    }

    public function pages()
    {
        return $this->hasMany(CurriculumImportPage::class, 'import_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
