<?php

namespace App\Services;

use Carbon\CarbonImmutable;

readonly class ParsedSearchQuery
{
    public function __construct(
        public string $query,
        public ?string $dateFilter,
        public ?CarbonImmutable $from,
        public ?CarbonImmutable $to,
    ) {}
}
