<?php

namespace App\Services;

use JsonException;

readonly class EmbeddingResult
{
    /**
     * @param  list<float>  $embedding
     */
    public function __construct(
        public array $embedding,
        public string $model,
        public string $driver,
    ) {}

    /**
     * @throws JsonException
     */
    public function toPgVector(): string
    {
        return json_encode($this->embedding, JSON_THROW_ON_ERROR);
    }
}
