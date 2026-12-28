<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GenerationLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'kind', 'model', 'input_tokens', 'output_tokens', 'status',
        'cost_cents', 'target_type', 'target_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
