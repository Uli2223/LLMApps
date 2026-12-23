<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiPersona extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'name', 'description', 'system_prompt', 'default_model', 'temperature', 'top_p', 'num_ctx', 'max_tokens', 'is_default'
    ];

    protected $casts = [
        'temperature' => 'float',
        'top_p' => 'float',
        'num_ctx' => 'int',
        'max_tokens' => 'int',
        'is_default' => 'bool',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function chatSessions()
    {
        return $this->hasMany(ChatSession::class);
    }
}