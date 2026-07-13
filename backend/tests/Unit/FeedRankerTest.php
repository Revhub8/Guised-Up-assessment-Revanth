<?php

namespace Tests\Unit;

use App\Services\FeedRanker;
use PHPUnit\Framework\TestCase;

class FeedRankerTest extends TestCase
{
    public function test_final_score_uses_the_exact_required_weights(): void
    {
        $ranker = new FeedRanker;
        $ranking = $ranker->rank(0.8, 0.7, 0.6, 0.5);

        $expected = 0.35 * 0.8 + 0.30 * 0.7 + 0.20 * 0.6 + 0.15 * 0.5;

        $this->assertSame(0.35, FeedRanker::RELATIONSHIP_WEIGHT);
        $this->assertSame(0.30, FeedRanker::SEMANTIC_WEIGHT);
        $this->assertSame(0.20, FeedRanker::AUTHENTICITY_WEIGHT);
        $this->assertSame(0.15, FeedRanker::FRESHNESS_WEIGHT);
        $this->assertEqualsWithDelta($expected, $ranking['final_score'], 1e-12);
    }

    public function test_components_and_final_score_are_clamped(): void
    {
        $ranking = (new FeedRanker)->rank(2.0, -1.0, 4.0, -3.0);

        $this->assertSame(1.0, $ranking['relationship_depth']);
        $this->assertSame(0.0, $ranking['semantic_similarity']);
        $this->assertSame(1.0, $ranking['authenticity_score']);
        $this->assertSame(0.0, $ranking['freshness_score']);
        $this->assertGreaterThanOrEqual(0.0, $ranking['final_score']);
        $this->assertLessThanOrEqual(1.0, $ranking['final_score']);
    }

    public function test_sorting_uses_score_then_created_at_then_id_descending(): void
    {
        $items = [
            $this->sortableItem(1, 100, 0.8),
            $this->sortableItem(2, 300, 0.7),
            $this->sortableItem(3, 200, 0.7),
            $this->sortableItem(4, 200, 0.7),
        ];

        $sorted = (new FeedRanker)->sort($items);

        $this->assertSame([1, 2, 4, 3], array_column($sorted, 'id'));
    }

    /** @return array{id: int, created_at_timestamp: int, ranking: array{final_score: float}} */
    private function sortableItem(int $id, int $createdAt, float $score): array
    {
        return [
            'id' => $id,
            'created_at_timestamp' => $createdAt,
            'ranking' => ['final_score' => $score],
        ];
    }
}
