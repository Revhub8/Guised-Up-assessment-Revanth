<?php

namespace App\Services;

use App\Models\Post;

class SearchService
{
    private const RESULT_LIMIT = 10;

    public function __construct(
        private readonly SearchQueryParser $parser,
        private readonly EmbeddingClient $embeddingClient,
    ) {}

    /**
     * @return array{data: list<array<string, mixed>>, meta: array{query: string, interpreted_date_filter: string|null}}
     */
    public function search(string $query): array
    {
        $parsed = $this->parser->parse($query, now());
        $embedding = $this->embeddingClient->embed($parsed->query);
        $vector = $embedding->toPgVector();
        $postsQuery = Post::query()
            ->with('author')
            ->where('embedding_model', $embedding->model);

        if ($parsed->from !== null && $parsed->to !== null) {
            $postsQuery->whereBetween('created_at', [$parsed->from, $parsed->to]);
        }

        $posts = $postsQuery
            ->select([
                'id',
                'author_id',
                'text',
                'image_url',
                'authenticity_score',
                'created_at',
            ])
            ->selectRaw(
                'GREATEST(0.0, LEAST(1.0, '
                .'1.0 - ((embedding <=> CAST(? AS vector)) / 2.0))) AS similarity',
                [$vector],
            )
            ->orderByRaw('embedding <=> CAST(? AS vector) ASC', [$vector])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::RESULT_LIMIT)
            ->get();

        return [
            'data' => $posts->map(fn (Post $post): array => [
                'id' => $post->id,
                'author' => [
                    'id' => $post->author->id,
                    'name' => $post->author->name,
                    'username' => $post->author->username,
                ],
                'text' => $post->text,
                'image_url' => $post->image_url,
                'created_at' => $post->created_at?->toIso8601String(),
                'authenticity_score' => (float) $post->authenticity_score,
                'similarity' => max(0.0, min(1.0, (float) $post->getAttribute('similarity'))),
            ])->all(),
            'meta' => [
                'query' => $parsed->query,
                'interpreted_date_filter' => $parsed->dateFilter,
            ],
        ];
    }
}
