<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Term extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'profile_id', 'curriculum_id', 'class', 'class_size',
        'start_date', 'lesson_days', 'lesson_minutes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'lesson_days' => 'array',
            'lesson_minutes' => 'array',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function profile()
    {
        return $this->belongsTo(Profile::class);
    }

    public function curriculum()
    {
        return $this->belongsTo(Curriculum::class);
    }

    public function weeks()
    {
        return $this->hasMany(Week::class);
    }
}
