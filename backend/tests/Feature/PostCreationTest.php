<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PostCreationTest extends TestCase
{
    use RefreshDatabase;

    private const MODEL = 'mock-deterministic-v1';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'embedding.url' => 'http://embedding-service.test',
            'embedding.timeout_seconds' => 1,
            'embedding.expected_dimensions' => 384,
            'embedding.expected_model' => self::MODEL,
            'embedding.expected_driver' => 'mock',
        ]);
    }

    public function test_authenticated_user_can_create_post_without_exposing_vector(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        Http::fake([
            'http://embedding-service.test/embed' => Http::response($this->embeddingPayload()),
        ]);

        $response = $this->postJson('/api/posts', [
            'text' => 'I missed my train and shared tea with two kind strangers at the station.',
            'image_url' => 'https://images.example.test/station-tea.jpg',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.author.id', $user->id)
            ->assertJsonPath('data.embedding_model', self::MODEL)
            ->assertJsonPath('data.authenticity_score', 0.75);

        $this->assertArrayNotHasKey('embedding', $response->json('data'));
        $this->assertDatabaseHas('posts', [
            'author_id' => $user->id,
            'embedding_model' => self::MODEL,
        ]);

        $post = Post::query()->sole();
        $dimensions = DB::scalar('SELECT vector_dims(embedding) FROM posts WHERE id = ?', [$post->id]);
        $this->assertSame(384, $dimensions);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'http://embedding-service.test/embed'
                && $request['text'] === 'I missed my train and shared tea with two kind strangers at the station.';
        });
    }

    public function test_unauthenticated_user_receives_401_without_embedding_request(): void
    {
        Http::fake();

        $this->postJson('/api/posts', [
            'text' => 'This request has valid content but no bearer token.',
        ])->assertUnauthorized();

        Http::assertNothingSent();
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_invalid_request_receives_422_without_embedding_request(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Http::fake();

        $this->postJson('/api/posts', [
            'text' => '   ',
            'image_url' => 'not-a-url',
        ])->assertUnprocessable()->assertJsonValidationErrors(['text', 'image_url']);

        Http::assertNothingSent();
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_embedding_failure_returns_503_and_leaves_no_post(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Http::fake([
            'http://embedding-service.test/embed' => Http::response(['detail' => 'unavailable'], 503),
        ]);

        $this->postJson('/api/posts', [
            'text' => 'A valid post that cannot be embedded right now.',
        ])->assertServiceUnavailable()->assertJson([
            'message' => 'Embedding service is unavailable.',
        ]);

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_wrong_embedding_size_returns_503_and_leaves_no_post(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Http::fake([
            'http://embedding-service.test/embed' => Http::response(
                $this->embeddingPayload(array_fill(0, 383, 0.1))
            ),
        ]);

        $this->postJson('/api/posts', [
            'text' => 'A valid post with an invalid upstream vector.',
        ])->assertServiceUnavailable();

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_wrong_embedding_metadata_returns_503_and_leaves_no_post(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $payload = $this->embeddingPayload();
        $payload['model'] = 'unexpected-model';
        Http::fake([
            'http://embedding-service.test/embed' => Http::response($payload),
        ]);

        $this->postJson('/api/posts', [
            'text' => 'A valid post with invalid upstream metadata.',
        ])->assertServiceUnavailable();

        $this->assertDatabaseCount('posts', 0);
    }

    /**
     * @param  list<float>|null  $embedding
     * @return array{embedding: list<float>, dimensions: int, model: string, driver: string}
     */
    private function embeddingPayload(?array $embedding = null): array
    {
        return [
            'embedding' => $embedding ?? array_fill(0, 384, 1 / sqrt(384)),
            'dimensions' => 384,
            'model' => self::MODEL,
            'driver' => 'mock',
        ];
    }
}
