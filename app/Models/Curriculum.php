<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Curriculum extends Model
{
    use HasFactory;

    protected $fillable = ['level_group', 'class', 'subject', 'version', 'status'];

    public function items()
    {
        return $this->hasMany(CurriculumItem::class);
    }

    public function imports()
    {
        return $this->hasMany(CurriculumImport::class);
    }

    public function terms()
    {
        return $this->hasMany(Term::class);
    }
}
