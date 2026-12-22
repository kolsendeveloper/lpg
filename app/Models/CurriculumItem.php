<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CurriculumItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'curriculum_id', 'strand', 'sub_strand', 'type', 'parent_code',
        'code', 'description', 'source_page',
    ];

    public function curriculum()
    {
        return $this->belongsTo(Curriculum::class);
    }

    public function weeks()
    {
        return $this->belongsToMany(Week::class, 'curriculum_item_week');
    }
}
