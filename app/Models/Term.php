<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Term extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'academic_year_id', 'parent_term_id', 'name',
        'profile_id', 'curriculum_id', 'class', 'class_size',
        'start_date', 'end_date', 'lesson_days', 'lesson_minutes',
        'scheme_source', 'scheme_status', 'scheme_file_path',
        'scheme_original_filename', 'scheme_uploaded_at', 'scheme_notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'lesson_days' => 'array',
            'lesson_minutes' => 'array',
            'scheme_uploaded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function parentTerm(): BelongsTo
    {
        return $this->belongsTo(Term::class, 'parent_term_id');
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class);
    }

    public function weeks(): HasMany
    {
        return $this->hasMany(Week::class);
    }
}
