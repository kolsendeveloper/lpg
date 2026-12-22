<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'school', 'circuit', 'district', 'teacher',
        'community_type', 'local_context', 'resources', 'special_needs',
    ];

    protected function casts(): array
    {
        return ['resources' => 'array', 'special_needs' => 'array'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function terms()
    {
        return $this->hasMany(Term::class);
    }
}
