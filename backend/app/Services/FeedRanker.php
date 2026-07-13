<?php

namespace App\Services;

use DateTimeInterface;

class FeedRanker
{
    public const RELATIONSHIP_WEIGHT = 0.35;

    public const SEMANTIC_WEIGHT = 0.30;

    public const AUTHENTICITY_WEIGHT = 0.20;

    public const FRESHNESS_WEIGHT = 0.15;

    public const FRESHNESS_DECAY_HOURS = 72.0;

    /**
     * @return array{relationship_depth: float, semantic_similarity: float, authenticity_score: float, freshness_score: float, final_score: float}
     */
    public function rank(
        float $relationshipDepth,
        float $semanticSimilarity,
        float $authenticityScore,
        float $freshnessScore,
    ): array {
        $relationshipDepth = $this->clamp($relationshipDepth);
        $semanticSimilarity = $this->clamp($semanticSimilarity);
        $authenticityScore = $this->clamp($authenticityScore);
        $freshnessScore = $this->clamp($freshnessScore);

        $finalScore = self::RELATIONSHIP_WEIGHT * $relationshipDepth
            + self::SEMANTIC_WEIGHT * $semanticSimilarity
            + self::AUTHENTICITY_WEIGHT * $authenticityScore
            + self::FRESHNESS_WEIGHT * $freshnessScore;

        return [
            'relationship_depth' => $relationshipDepth,
            'semantic_similarity' => $semanticSimilarity,
            'authenticity_score' => $authenticityScore,
            'freshness_score' => $freshnessScore,
            'final_score' => $this->clamp($finalScore),
        ];
    }

    public function freshness(DateTimeInterface $createdAt, DateTimeInterface $now): float
    {
        $ageHours = max(0.0, ($now->getTimestamp() - $createdAt->getTimestamp()) / 3600.0);

        return $this->clamp(exp(-$ageHours / self::FRESHNESS_DECAY_HOURS));
    }

    /**
     * @param  list<array{id: int, created_at_timestamp: int, ranking: array{final_score: float}}>  $items
     * @return list<array{id: int, created_at_timestamp: int, ranking: array{final_score: float}}>
     */
    public function sort(array $items): array
    {
        usort($items, function (array $left, array $right): int {
            $scoreComparison = $right['ranking']['final_score'] <=> $left['ranking']['final_score'];

            if ($scoreComparison !== 0) {
                return $scoreComparison;
            }

            $createdAtComparison = $right['created_at_timestamp'] <=> $left['created_at_timestamp'];

            if ($createdAtComparison !== 0) {
                return $createdAtComparison;
            }

            return $right['id'] <=> $left['id'];
        });

        return $items;
    }

    private function clamp(float $value): float
    {
        if (! is_finite($value)) {
            return 0.0;
        }

        return max(0.0, min(1.0, $value));
    }
}
