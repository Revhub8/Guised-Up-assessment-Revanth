<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CreatesFeedPosts;
use Tests\TestCase;

class InteractionEndpointTest extends TestCase
{
    use CreatesFeedPosts;
    use RefreshDatabase;

    public function test_interaction_endpoint_requires_authentication(): void
    {
        $post = $this->createFeedPost(User::factory()->create());

        $this->postJson('/api/interactions', [
            'post_id' => $post->id,
            'type' => 'view',
        ])->assertUnauthorized();

        $this->assertDatabaseCount('interactions', 0);
    }

    public function test_valid_interaction_returns_201(): void
    {
        $viewer = User::factory()->create();
        $post = $this->createFeedPost(User::factory()->create());
        Sanctum::actingAs($viewer);

        $this->postJson('/api/interactions', [
            'post_id' => $post->id,
            'type' => 'reaction',
        ])->assertCreated()
            ->assertJsonPath('data.post_id', $post->id)
            ->assertJsonPath('data.type', 'reaction');
    }

    public function test_saved_interaction_always_belongs_to_authenticated_user(): void
    {
        $viewer = User::factory()->create();
        $otherUser = User::factory()->create();
        $post = $this->createFeedPost($otherUser);
        Sanctum::actingAs($viewer);

        $this->postJson('/api/interactions', [
            'post_id' => $post->id,
            'type' => 'reply',
            'user_id' => $otherUser->id,
        ])->assertCreated();

        $this->assertDatabaseHas('interactions', [
            'user_id' => $viewer->id,
            'post_id' => $post->id,
            'type' => 'reply',
        ]);
        $this->assertDatabaseMissing('interactions', [
            'user_id' => $otherUser->id,
            'post_id' => $post->id,
        ]);
    }

    public function test_invalid_interaction_type_returns_422(): void
    {
        $viewer = User::factory()->create();
        $post = $this->createFeedPost(User::factory()->create());
        Sanctum::actingAs($viewer);

        $this->postJson('/api/interactions', [
            'post_id' => $post->id,
            'type' => 'like',
        ])->assertUnprocessable()->assertJsonValidationErrors('type');

        $this->assertDatabaseCount('interactions', 0);
    }

    public function test_missing_post_returns_422(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/interactions', [
            'post_id' => 999999,
            'type' => 'view',
        ])->assertUnprocessable()->assertJsonValidationErrors('post_id');

        $this->assertDatabaseCount('interactions', 0);
    }
}
