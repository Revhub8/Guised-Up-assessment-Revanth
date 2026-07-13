<?php

namespace Tests\Unit;

use App\Services\VectorSimilarity;
use PHPUnit\Framework\TestCase;

class VectorSimilarityTest extends TestCase
{
    public function test_pgvector_strings_are_parsed_and_cosine_is_normalized(): void
    {
        $service = new VectorSimilarity;
        $first = array_fill(0, 384, 0.0);
        $first[0] = 1.0;
        $opposite = $first;
        $opposite[0] = -1.0;

        $parsedFirst = $service->parse(json_encode($first, JSON_THROW_ON_ERROR));
        $parsedOpposite = $service->parse(json_encode($opposite, JSON_THROW_ON_ERROR));

        $this->assertNotNull($parsedFirst);
        $this->assertNotNull($parsedOpposite);
        $this->assertSame(1.0, $service->normalizedCosine($parsedFirst, $parsedFirst));
        $this->assertSame(0.0, $service->normalizedCosine($parsedFirst, $parsedOpposite));
    }

    public function test_malformed_and_wrong_dimension_vectors_are_rejected_safely(): void
    {
        $service = new VectorSimilarity;

        $this->assertNull($service->parse('not-a-vector'));
        $this->assertNull($service->parse('[1,2,3]'));
        $this->assertNull($service->parse(array_fill(0, 384, INF)));
    }
}
