<?php

return [
    'ai_provider' => env('STUDIO_AI_PROVIDER', 'gemini'),
    'ollama_model' => env('OLLAMA_MODEL', 'llama3.2'),
    'gemini_key' => env('GEMINI_API_KEY'),
    'gemini_model' => env('GEMINI_MODEL', 'gemini-3.6-flash'),
    'brave_key' => env('BRAVE_SEARCH_API_KEY'),
    'places_key' => env('GOOGLE_PLACES_API_KEY'),
    'registration' => env('STUDIO_REGISTRATION', true),
];
