<?php

namespace Tests\Feature;

use App\Models\Interaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CreatesFeedPosts;
use Tests\TestCase;

class FeedEndpointTest extends TestCase
{
    use CreatesFeedPosts;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-07-13 12:00:00 UTC');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_feed_requires_authentication(): void
    {
        $this->getJson('/api/feed')->assertUnauthorized();
    }

    public function test_feed_returns_twenty_results_per_page_with_metadata(): void
    {
        $viewer = User::factory()->create();
        $author = User::factory()->create();

        for ($index = 0; $index < 25; $index++) {
            $this->createFeedPost($author, [
                'text' => "Candidate post {$index}",
                'created_at' => now()->subMinutes($index),
            ]);
        }

        Sanctum::actingAs($viewer);

        $firstPage = $this->getJson('/api/feed?page=1')
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJson([
                'meta' => [
                    'current_page' => 1,
                    'per_page' => 20,
                    'total' => 25,
                    'last_page' => 2,
                    'has_more' => true,
                ],
            ]);

        $this->getJson('/api/feed?page=2')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.has_more', false);

        $this->assertCount(20, $firstPage->json('data'));
    }

    public function test_feed_response_never_exposes_embeddings(): void
    {
        $viewer = User::factory()->create();
        $this->createFeedPost(User::factory()->create());
        Sanctum::actingAs($viewer);

        $item = $this->getJson('/api/feed')->assertOk()->json('data.0');

        $this->assertArrayNotHasKey('embedding', $item);
        $this->assertArrayNotHasKey('embedding_model', $item);
    }

    public function test_cold_start_semantic_score_is_point_five(): void
    {
        $viewer = User::factory()->create();
        $post = $this->createFeedPost(User::factory()->create());
        Sanctum::actingAs($viewer);

        $item = $this->feedItem($this->getJson('/api/feed')->json('data'), $post->id);

        $this->assertSame(0.5, $item['ranking']['semantic_similarity']);
    }

    public function test_stronger_viewer_to_author_relationship_increases_relationship_score(): void
    {
        $viewer = User::factory()->create();
        $weakAuthor = User::factory()->create();
        $strongAuthor = User::factory()->create();
        $weakPost = $this->createFeedPost($weakAuthor);
        $strongPost = $this->createFeedPost($strongAuthor);

        Interaction::query()->create([
            'user_id' => $viewer->id,
            'post_id' => $weakPost->id,
            'type' => 'view',
        ]);
        Interaction::query()->create([
            'user_id' => $viewer->id,
            'post_id' => $strongPost->id,
            'type' => 'reply',
        ]);

        Sanctum::actingAs($viewer);
        $items = $this->getJson('/api/feed')->json('data');
        $weak = $this->feedItem($items, $weakPost->id);
        $strong = $this->feedItem($items, $strongPost->id);

        $this->assertEqualsWithDelta(
            1 - exp(-0.2 / 10),
            $weak['ranking']['relationship_depth'],
            1e-12,
        );
        $this->assertEqualsWithDelta(
            1 - exp(-2.0 / 10),
            $strong['ranking']['relationship_depth'],
            1e-12,
        );
        $this->assertGreaterThan(
            $weak['ranking']['relationship_depth'],
            $strong['ranking']['relationship_depth'],
        );
    }

    public function test_another_users_global_reactions_do_not_affect_viewer_score(): void
    {
        $viewer = User::factory()->create();
        $author = User::factory()->create();
        $otherUser = User::factory()->create();
        $post = $this->createFeedPost($author);
        Sanctum::actingAs($viewer);

        $before = $this->feedItem($this->getJson('/api/feed')->json('data'), $post->id);

        for ($index = 0; $index < 8; $index++) {
            Interaction::query()->create([
                'user_id' => $otherUser->id,
                'post_id' => $post->id,
                'type' => 'reaction',
            ]);
        }

        $after = $this->feedItem($this->getJson('/api/feed')->json('data'), $post->id);

        $this->assertSame($before['ranking'], $after['ranking']);
    }

    public function test_self_interactions_do_not_increase_relationship_score(): void
    {
        $viewer = User::factory()->create();
        $ownPost = $this->createFeedPost($viewer);
        Interaction::query()->create([
            'user_id' => $viewer->id,
            'post_id' => $ownPost->id,
            'type' => 'reply',
        ]);
        Sanctum::actingAs($viewer);

        $item = $this->feedItem($this->getJson('/api/feed')->json('data'), $ownPost->id);

        $this->assertEqualsWithDelta(0.0, $item['ranking']['relationship_depth'], 1e-12);
    }

    public function test_reaction_history_changes_semantic_score_for_compatible_vectors(): void
    {
        $viewer = User::factory()->create();
        $author = User::factory()->create();
        $candidate = $this->createFeedPost($author, ['embedding' => $this->unitVector(7)]);
        $historyPost = $this->createFeedPost($author, ['embedding' => $this->unitVector(7)]);
        Sanctum::actingAs($viewer);

        $coldItem = $this->feedItem($this->getJson('/api/feed')->json('data'), $candidate->id);
        $this->assertSame(0.5, $coldItem['ranking']['semantic_similarity']);

        Interaction::query()->create([
            'user_id' => $viewer->id,
            'post_id' => $historyPost->id,
            'type' => 'reaction',
        ]);

        $personalizedItem = $this->feedItem(
            $this->getJson('/api/feed')->json('data'),
            $candidate->id,
        );

        $this->assertEqualsWithDelta(
            1.0,
            $personalizedItem['ranking']['semantic_similarity'],
            1e-12,
        );
    }

    public function test_incompatible_embedding_models_fall_back_safely_to_point_five(): void
    {
        $viewer = User::factory()->create();
        $author = User::factory()->create();
        $candidate = $this->createFeedPost($author, [
            'embedding' => $this->unitVector(4),
            'embedding_model' => 'candidate-model',
        ]);
        $historyPost = $this->createFeedPost($author, [
            'embedding' => $this->unitVector(4),
            'embedding_model' => 'history-model',
        ]);
        Interaction::query()->create([
            'user_id' => $viewer->id,
            'post_id' => $historyPost->id,
            'type' => 'reaction',
        ]);
        Sanctum::actingAs($viewer);

        $item = $this->feedItem($this->getJson('/api/feed')->json('data'), $candidate->id);

        $this->assertSame(0.5, $item['ranking']['semantic_similarity']);
    }
}
