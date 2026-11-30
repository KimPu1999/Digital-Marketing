<?php

return [
    'driver' => env('AI_DRIVER', 'openai'),
    'default_provider' => env('AI_DEFAULT_PROVIDER', 'openai'),
    'openai' => [
        'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        'api_key_env' => env('OPENAI_API_KEY_ENV', 'OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL'),
        'embedding_model' => env('OPENAI_EMBEDDING_MODEL'),
        'timeout' => (int) env('OPENAI_TIMEOUT', 30),
        'connect_timeout' => (int) env('OPENAI_CONNECT_TIMEOUT', 10),
        'stream_timeout' => (int) env('OPENAI_STREAM_TIMEOUT', 180),
        'stream_read_timeout' => (int) env('OPENAI_STREAM_READ_TIMEOUT', 60),
    ],
    'limits' => [
        'max_input_chars' => (int) env('AI_MAX_INPUT_CHARS', 20000),
        'max_output_tokens' => (int) env('AI_MAX_OUTPUT_TOKENS', 1200),
        'monthly_budget' => env('AI_MONTHLY_BUDGET'),
    ],
    'privacy' => [
        'store_full_prompts' => filter_var(env('AI_STORE_FULL_PROMPTS', false), FILTER_VALIDATE_BOOL),
        'conversation_retention_days' => (int) env('AI_CONVERSATION_RETENTION_DAYS', 90),
    ],
];
