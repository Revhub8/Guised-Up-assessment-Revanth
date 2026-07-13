<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class SearchQueryParser
{
    public function parse(string $query, CarbonInterface $now): ParsedSearchQuery
    {
        $query = preg_replace('/\s+/u', ' ', trim($query)) ?: trim($query);
        $now = CarbonImmutable::instance($now);
        $dateFilter = null;
        $from = null;
        $to = null;

        if (preg_match(
            '/(?<![\p{L}\p{N}_])(last week|yesterday|today)(?![\p{L}\p{N}_])/iu',
            $query,
            $matches,
        ) === 1) {
            $dateFilter = mb_strtolower($matches[1]);

            if ($dateFilter === 'today') {
                $from = $now->startOfDay();
                $to = $now;
            } elseif ($dateFilter === 'yesterday') {
                $from = $now->subDay()->startOfDay();
                $to = $from->endOfDay();
            } elseif ($dateFilter === 'last week') {
                $from = $now->subDays(7);
                $to = $now;
            }
        }

        return new ParsedSearchQuery($query, $dateFilter, $from, $to);
    }
}
