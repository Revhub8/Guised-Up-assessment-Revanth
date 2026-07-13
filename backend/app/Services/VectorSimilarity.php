<?php

namespace App\Services;

use JsonException;

class VectorSimilarity
{
    public const DIMENSIONS = 384;

    /**
     * Parse either PostgreSQL's pgvector string form or an in-memory array.
     *
     * @return list<float>|null
     */
    public function parse(mixed $value): ?array
    {
        if (is_string($value)) {
            $value = trim($value);

            if (! str_starts_with($value, '[') || ! str_ends_with($value, ']')) {
                return null;
            }

            try {
                $value = json_decode($value, true, flags: JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                return null;
            }
        }

        if (! is_array($value) || ! array_is_list($value) || count($value) !== self::DIMENSIONS) {
            return null;
        }

        $vector = [];

        foreach ($value as $component) {
            if (is_bool($component) || ! is_numeric($component)) {
                return null;
            }

            $component = (float) $component;

            if (! is_finite($component)) {
                return null;
            }

            $vector[] = $component;
        }

        return $vector;
    }

    /**
     * Return cosine similarity normalized from [-1, 1] to [0, 1].
     * Invalid and zero-magnitude vectors return null.
     *
     * @param  list<float>  $left
     * @param  list<float>  $right
     */
    public function normalizedCosine(array $left, array $right): ?float
    {
        if (count($left) !== self::DIMENSIONS || count($right) !== self::DIMENSIONS) {
            return null;
        }

        $dotProduct = 0.0;
        $leftMagnitudeSquared = 0.0;
        $rightMagnitudeSquared = 0.0;

        for ($index = 0; $index < self::DIMENSIONS; $index++) {
            $leftValue = $left[$index] ?? null;
            $rightValue = $right[$index] ?? null;

            if (! is_float($leftValue) || ! is_float($rightValue)
                || ! is_finite($leftValue) || ! is_finite($rightValue)) {
                return null;
            }

            $dotProduct += $leftValue * $rightValue;
            $leftMagnitudeSquared += $leftValue * $leftValue;
            $rightMagnitudeSquared += $rightValue * $rightValue;
        }

        if ($leftMagnitudeSquared <= 0.0 || $rightMagnitudeSquared <= 0.0) {
            return null;
        }

        $cosine = $dotProduct / sqrt($leftMagnitudeSquared * $rightMagnitudeSquared);
        $cosine = max(-1.0, min(1.0, $cosine));

        return max(0.0, min(1.0, ($cosine + 1.0) / 2.0));
    }
}
