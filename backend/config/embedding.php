<?php

return [
    'url' => env('EMBEDDING_SERVICE_URL', 'http://127.0.0.1:8001'),
    'timeout_seconds' => (float) env('EMBEDDING_TIMEOUT_SECONDS', 5),
    'expected_dimensions' => (int) env('EMBEDDING_EXPECTED_DIMENSIONS', 384),
    'expected_model' => env(
        'EMBEDDING_EXPECTED_MODEL',
        'sentence-transformers/all-MiniLM-L6-v2'
    ),
    'expected_driver' => env('EMBEDDING_EXPECTED_DRIVER', 'sentence_transformer'),
];
