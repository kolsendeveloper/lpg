<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CurriculumImport extends Model
{
    use HasFactory;

    protected $fillable = ['curriculum_id', 'file_path', 'status', 'notes'];

    public function curriculum()
    {
        return $this->belongsTo(Curriculum::class);
    }

    public function rows()
    {
        return $this->hasMany(CurriculumImportRow::class, 'import_id');
    }
}
