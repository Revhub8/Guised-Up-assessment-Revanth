<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CreatesFeedPosts;
use Tests\TestCase;

class SearchEndpointTest extends TestCase
{
    use CreatesFeedPosts;
    use RefreshDatabase;

    private const MODEL = 'mock-deterministic-v1';

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-07-13 12:00:00 UTC');
        config([
            'embedding.url' => 'http://embedding-service.test',
            'embedding.timeout_seconds' => 1,
            'embedding.expected_dimensions' => 384,
            'embedding.expected_model' => self::MODEL,
            'embedding.expected_driver' => 'mock',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_search_requires_authentication(): void
    {
        Http::fake();

        $this->getJson('/api/search?q=train')->assertUnauthorized();

        Http::assertNothingSent();
    }

    public function test_missing_query_returns_validation_error(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Http::fake();

        $this->getJson('/api/search')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('q');

        Http::assertNothingSent();
    }

    public function test_blank_query_is_rejected_after_trimming(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Http::fake();

        $this->getJson('/api/search?q=%20%20%20')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('q');

        Http::assertNothingSent();
    }

    public function test_query_over_two_hundred_characters_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Http::fake();

        $this->getJson('/api/search?q='.str_repeat('a', 201))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('q');

        Http::assertNothingSent();
    }

    public function test_search_returns_at_most_ten_results(): void
    {
        $viewer = User::factory()->create();
        $author = User::factory()->create();

        for ($index = 0; $index < 12; $index++) {
            $this->createSearchPost($author, [
                'text' => "Search candidate {$index}",
                'created_at' => now()->subMinutes($index),
            ]);
        }

        Sanctum::actingAs($viewer);
        $this->fakeEmbedding();

        $this->getJson('/api/search?q=train')
            ->assertOk()
            ->assertJsonCount(10, 'data');
    }

    public function test_results_are_ordered_by_pgvector_cosine_similarity(): void
    {
        $viewer = User::factory()->create();
        $author = User::factory()->create();
        $best = $this->createSearchPost($author, ['embedding' => $this->unitVector(0)]);
        $middle = $this->createSearchPost($author, ['embedding' => $this->unitVector(1)]);
        $worst = $this->createSearchPost($author, ['embedding' => $this->unitVector(0, -1.0)]);
        Sanctum::actingAs($viewer);
        $this->fakeEmbedding($this->vectorValues(0));

        $response = $this->getJson('/api/search?q=train')->assertOk();

        $this->assertSame(
            [$best->id, $middle->id, $worst->id],
            array_column($response->json('data'), 'id'),
        );
        $this->assertEqualsWithDelta(1.0, $response->json('data.0.similarity'), 1e-12);
        $this->assertEqualsWithDelta(0.5, $response->json('data.1.similarity'), 1e-12);
        $this->assertEqualsWithDelta(0.0, $response->json('data.2.similarity'), 1e-12);
    }

    public function test_today_filter_uses_start_of_current_day_through_now(): void
    {
        $viewer = User::factory()->create();
        $author = User::factory()->create();
        $today = $this->createSearchPost($author, ['created_at' => now()->subHour()]);
        $this->createSearchPost($author, ['created_at' => now()->subDay()]);
        $this->createSearchPost($author, ['created_at' => now()->addMinute()]);
        Sanctum::actingAs($viewer);
        $this->fakeEmbedding();

        $response = $this->getJson('/api/search?q=train%20today')->assertOk();

        $this->assertSame([$today->id], array_column($response->json('data'), 'id'));
        $response
            ->assertJsonPath('meta.query', 'train today')
            ->assertJsonPath('meta.interpreted_date_filter', 'today');
        Http::assertSent(fn ($request): bool => $request['text'] === 'train today');
    }

    public function test_yesterday_filter_uses_previous_calendar_day(): void
    {
        $viewer = User::factory()->create();
        $author = User::factory()->create();
        $yesterday = $this->createSearchPost($author, [
            'created_at' => now()->subDay()->startOfDay()->addHours(8),
        ]);
        $this->createSearchPost($author, ['created_at' => now()->subHours(2)]);
        $this->createSearchPost($author, ['created_at' => now()->subDays(2)]);
        Sanctum::actingAs($viewer);
        $this->fakeEmbedding();

        $response = $this->getJson('/api/search?q=stories%20yesterday')->assertOk();

        $this->assertSame([$yesterday->id], array_column($response->json('data'), 'id'));
        $response->assertJsonPath('meta.interpreted_date_filter', 'yesterday');
    }

    public function test_last_week_filter_uses_previous_seven_days(): void
    {
        $viewer = User::factory()->create();
        $author = User::factory()->create();
        $recent = $this->createSearchPost($author, ['created_at' => now()->subDays(6)]);
        $boundary = $this->createSearchPost($author, ['created_at' => now()->subDays(7)]);
        $this->createSearchPost($author, ['created_at' => now()->subDays(7)->subSecond()]);
        Sanctum::actingAs($viewer);
        $this->fakeEmbedding();

        $response = $this->getJson('/api/search?q=travel%20last%20week')->assertOk();

        $this->assertEqualsCanonicalizing(
            [$recent->id, $boundary->id],
            array_column($response->json('data'), 'id'),
        );
        $response->assertJsonPath('meta.interpreted_date_filter', 'last week');
    }

    public function test_incompatible_embedding_models_are_excluded(): void
    {
        $viewer = User::factory()->create();
        $author = User::factory()->create();
        $compatible = $this->createSearchPost($author);
        $this->createSearchPost($author, ['embedding_model' => 'other-model']);
        Sanctum::actingAs($viewer);
        $this->fakeEmbedding();

        $response = $this->getJson('/api/search?q=train')->assertOk();

        $this->assertSame([$compatible->id], array_column($response->json('data'), 'id'));
    }

    public function test_upstream_embedding_failure_returns_503(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Http::fake([
            'http://embedding-service.test/embed' => Http::response(['detail' => 'unavailable'], 503),
        ]);

        $this->getJson('/api/search?q=train')
            ->assertServiceUnavailable()
            ->assertJson(['message' => 'Embedding service is unavailable.']);
    }

    public function test_invalid_upstream_dimensions_return_503(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->fakeEmbedding(array_fill(0, 383, 0.1));

        $this->getJson('/api/search?q=train')->assertServiceUnavailable();
    }

    public function test_incompatible_upstream_metadata_returns_503(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->fakeEmbedding(metadata: ['model' => 'unexpected-model']);

        $this->getJson('/api/search?q=train')->assertServiceUnavailable();
    }

    public function test_search_response_does_not_expose_vectors_or_cosine_distance(): void
    {
        $viewer = User::factory()->create();
        $this->createSearchPost(User::factory()->create());
        Sanctum::actingAs($viewer);
        $this->fakeEmbedding();

        $item = $this->getJson('/api/search?q=train')->assertOk()->json('data.0');

        $this->assertArrayNotHasKey('embedding', $item);
        $this->assertArrayNotHasKey('embedding_model', $item);
        $this->assertArrayNotHasKey('cosine_distance', $item);
    }

    public function test_similarity_is_normalized_between_zero_and_one(): void
    {
        $viewer = User::factory()->create();
        $author = User::factory()->create();
        $this->createSearchPost($author, ['embedding' => $this->unitVector(0)]);
        $this->createSearchPost($author, ['embedding' => $this->unitVector(0, -1.0)]);
        Sanctum::actingAs($viewer);
        $this->fakeEmbedding($this->vectorValues(0));

        $items = $this->getJson('/api/search?q=train')->assertOk()->json('data');

        foreach ($items as $item) {
            $this->assertGreaterThanOrEqual(0.0, $item['similarity']);
            $this->assertLessThanOrEqual(1.0, $item['similarity']);
        }
    }

    public function test_empty_results_return_an_empty_data_array_and_metadata(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->fakeEmbedding();

        $this->getJson('/api/search?q=train')
            ->assertOk()
            ->assertExactJson([
                'data' => [],
                'meta' => [
                    'query' => 'train',
                    'interpreted_date_filter' => null,
                ],
            ]);
    }

    /** @param  array<string, mixed>  $attributes */
    private function createSearchPost(User $author, array $attributes = []): Post
    {
        return $this->createFeedPost($author, array_merge([
            'embedding_model' => self::MODEL,
        ], $attributes));
    }

    /**
     * @param  list<float>|null  $embedding
     * @param  array<string, mixed>  $metadata
     */
    private function fakeEmbedding(?array $embedding = null, array $metadata = []): void
    {
        Http::fake([
            'http://embedding-service.test/embed' => Http::response(array_merge([
                'embedding' => $embedding ?? $this->vectorValues(),
                'dimensions' => 384,
                'model' => self::MODEL,
                'driver' => 'mock',
            ], $metadata)),
        ]);
    }

    /** @return list<float> */
    private function vectorValues(int $axis = 0, float $direction = 1.0): array
    {
        $values = array_fill(0, 384, 0.0);
        $values[$axis] = $direction;

        return $values;
    }
}
