<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Week extends Model
{
    use HasFactory;

    protected $fillable = [
        'term_id', 'number', 'week_ending', 'topic', 'keywords',
        'resources', 'summary', 'teacher_note', 'source',
        'lesson_count_estimate', 'uploaded_row_number',
    ];

    protected function casts(): array
    {
        return [
            'week_ending' => 'date',
            'keywords' => 'array',
            'resources' => 'array',
        ];
    }

    public function term()
    {
        return $this->belongsTo(Term::class);
    }

    public function lessons()
    {
        return $this->hasMany(Lesson::class);
    }

    public function curriculumItems()
    {
        return $this->belongsToMany(CurriculumItem::class, 'curriculum_item_week');
    }
}
