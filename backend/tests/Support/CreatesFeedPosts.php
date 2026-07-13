<?php

namespace Tests\Support;

use App\Models\Post;
use App\Models\User;
use JsonException;

trait CreatesFeedPosts
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function createFeedPost(User $author, array $attributes = []): Post
    {
        $createdAt = $attributes['created_at'] ?? now()->subHour();
        unset($attributes['created_at'], $attributes['updated_at']);

        $post = Post::query()->create(array_merge([
            'author_id' => $author->id,
            'text' => 'A realistic test post about an ordinary moment shared with a neighbour.',
            'image_url' => null,
            'authenticity_score' => 0.5,
            'embedding' => $this->unitVector(),
            'embedding_model' => 'test-model-v1',
        ], $attributes));

        $post->forceFill([
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ])->saveQuietly();

        return $post->refresh();
    }

    /**
     * @throws JsonException
     */
    protected function unitVector(int $axis = 0, float $direction = 1.0): string
    {
        $values = array_fill(0, 384, 0.0);
        $values[$axis] = $direction;

        return json_encode($values, JSON_THROW_ON_ERROR);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    protected function feedItem(array $items, int $postId): array
    {
        foreach ($items as $item) {
            if ($item['id'] === $postId) {
                return $item;
            }
        }

        $this->fail("Feed did not contain post {$postId}.");
    }
}
