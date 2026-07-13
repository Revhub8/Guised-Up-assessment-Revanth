<?php

namespace App\Services;

class AuthenticityScorer
{
    /**
     * This is an explainable MVP proxy, not a determination of genuine authenticity.
     * Images are intentionally not inspected. "Excessive uppercase" means at least
     * 10 letters with more than 60% of cased letters uppercase.
     */
    public function score(string $text): float
    {
        $score = 0.50;
        $length = mb_strlen($text);

        if ($length >= 40 && $length <= 500) {
            $score += 0.15;
        }

        if ($this->containsFirstPersonTerm($text)) {
            $score += 0.10;
        }

        if ($this->countMatches('/(?:^|\s)#[\p{L}\p{N}_]+/u', $text) > 3) {
            $score -= 0.10;
        }

        if ($this->countMatches('~https?://[^\s]+~iu', $text) > 2) {
            $score -= 0.10;
        }

        if ($this->hasExcessiveUppercase($text)) {
            $score -= 0.05;
        }

        return round(max(0.0, min(1.0, $score)), 2);
    }

    private function containsFirstPersonTerm(string $text): bool
    {
        return preg_match(
            "/\b(i'm|i've|i'd|i'll|i|me|my|mine|myself|we're|we've|we'd|we'll|we|us|our|ours|ourselves)\b/iu",
            $text,
        ) === 1;
    }

    private function hasExcessiveUppercase(string $text): bool
    {
        $letters = $this->countMatches('/\p{L}/u', $text);

        if ($letters < 10) {
            return false;
        }

        $uppercaseLetters = $this->countMatches('/\p{Lu}/u', $text);

        return ($uppercaseLetters / $letters) > 0.60;
    }

    private function countMatches(string $pattern, string $text): int
    {
        $count = preg_match_all($pattern, $text);

        return $count === false ? 0 : $count;
    }
}
