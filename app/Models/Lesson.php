<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    use HasFactory;

    protected $fillable = [
        'week_id', 'day', 'minutes', 'objectives', 'starter', 'main',
        'plenary', 'support', 'challenge', 'assessment', 'homework', 'extra',
        'is_ai_generated',
    ];

    protected function casts(): array
    {
        return ['objectives' => 'array', 'extra' => 'array', 'is_ai_generated' => 'boolean'];
    }

    public function week()
    {
        return $this->belongsTo(Week::class);
    }
}
