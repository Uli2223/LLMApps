<?php

return [
    'model' => env('ASSISTANT_MODEL', 'qwen2.5-coder:7b'),
    'temperature' => (float) env('ASSISTANT_TEMPERATURE', 0.0),
    'num_ctx' => (int) env('ASSISTANT_NUM_CTX', 4096),
    'prompt_path' => resource_path('prompts/teller_system_prompt.txt'),
    'document_path' => resource_path('prompts/dokumen_limit_transfer.txt'),
];
