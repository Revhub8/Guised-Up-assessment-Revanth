<?php

namespace Tests\Unit;

use App\Services\AuthenticityScorer;
use PHPUnit\Framework\TestCase;

class AuthenticityScorerTest extends TestCase
{
    public function test_score_is_deterministic_and_applies_positive_proxy_signals(): void
    {
        $scorer = new AuthenticityScorer;
        $text = 'I had a difficult morning, but my neighbour stopped to share breakfast with me.';

        $first = $scorer->score($text);
        $second = $scorer->score($text);

        $this->assertSame(0.75, $first);
        $this->assertSame($first, $second);
    }

    public function test_score_applies_negative_signals_and_remains_clamped(): void
    {
        $scorer = new AuthenticityScorer;
        $text = str_repeat('LOUD MESSAGE ', 45)
            .'#ONE #TWO #THREE #FOUR '
            .'https://one.test https://two.test https://three.test';

        $score = $scorer->score($text);

        $this->assertSame(0.25, $score);
        $this->assertGreaterThanOrEqual(0.0, $score);
        $this->assertLessThanOrEqual(1.0, $score);
    }
}
