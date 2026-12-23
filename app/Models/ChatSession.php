<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatSession extends Model
{
    protected $fillable = [
        'user_id', 'title', 'model', 'ai_persona_id', 'system_prompt',
        'temperature', 'top_p', 'num_ctx', 'max_tokens',
    ];

    protected $casts = [
        'temperature' => 'float',
        'top_p' => 'float',
        'num_ctx' => 'int',
        'max_tokens' => 'int',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(AiPersona::class, 'ai_persona_id');
    }
}
