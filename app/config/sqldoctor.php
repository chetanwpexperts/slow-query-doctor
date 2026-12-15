<?php

return [
    'provider' => env('AI_PROVIDER', 'gemini'),
    'model' => env('AI_MODEL', 'gemini-3.5-flash-lite'),
    'timeout' => (int) env('AI_TIMEOUT', 120),
];
