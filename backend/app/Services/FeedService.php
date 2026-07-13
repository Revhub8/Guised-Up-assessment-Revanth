<?php

namespace App\Services;

use App\Models\Interaction;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Collection;

class FeedService
{
    private const CANDIDATE_DAYS = 30;

    private const MAX_CANDIDATES = 200;

    private const HISTORY_POSTS = 5;

    private const PER_PAGE = 20;

    public function __construct(
        private readonly RelationshipService $relationships,
        private readonly VectorSimilarity $vectors,
        private readonly FeedRanker $ranker,
    ) {}

    /** @return array{data: list<array<string, mixed>>, meta: array<string, int|bool>} */
    public function forUser(User $viewer, int $page = 1): array
    {
        $page = max(1, $page);
        $now = now();
        $candidates = Post::query()
            ->with('author')
            ->where('created_at', '>=', $now->copy()->subDays(self::CANDIDATE_DAYS))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::MAX_CANDIDATES)
            ->get();

        $relationshipDepths = $this->relationships->depthsForViewer($viewer);
        $history = $this->semanticHistory($viewer);
        $reactedPostIds = $this->reactedPostIds($viewer, $candidates);
        $rankedItems = [];

        foreach ($candidates as $post) {
            $relationshipDepth = $relationshipDepths[$post->author_id] ?? 0.0;
            $semanticSimilarity = $this->semanticSimilarity($post, $history);
            $freshnessScore = $this->ranker->freshness($post->created_at, $now);
            $ranking = $this->ranker->rank(
                $relationshipDepth,
                $semanticSimilarity,
                (float) $post->authenticity_score,
                $freshnessScore,
            );

            $rankedItems[] = [
                'id' => $post->id,
                'created_at_timestamp' => $post->created_at->getTimestamp(),
                'author' => [
                    'id' => $post->author->id,
                    'name' => $post->author->name,
                    'username' => $post->author->username,
                ],
                'text' => $post->text,
                'image_url' => $post->image_url,
                'created_at' => $post->created_at->toIso8601String(),
                'viewer_has_reacted' => isset($reactedPostIds[$post->id]),
                'ranking' => $ranking,
            ];
        }

        $rankedItems = $this->ranker->sort($rankedItems);
        $total = count($rankedItems);
        $lastPage = max(1, (int) ceil($total / self::PER_PAGE));
        $pageItems = array_slice($rankedItems, ($page - 1) * self::PER_PAGE, self::PER_PAGE);

        foreach ($pageItems as &$item) {
            unset($item['created_at_timestamp']);
        }
        unset($item);

        return [
            'data' => $pageItems,
            'meta' => [
                'current_page' => $page,
                'per_page' => self::PER_PAGE,
                'total' => $total,
                'last_page' => $lastPage,
                'has_more' => $page < $lastPage,
            ],
        ];
    }

    /**
     * @return list<array{model: string, vector: list<float>}>
     */
    private function semanticHistory(User $viewer): array
    {
        $postIds = Interaction::query()
            ->where('user_id', $viewer->id)
            ->whereIn('type', ['reaction', 'reply'])
            ->select('post_id')
            ->selectRaw('MAX(created_at) AS last_interacted_at')
            ->groupBy('post_id')
            ->orderByDesc('last_interacted_at')
            ->limit(self::HISTORY_POSTS)
            ->pluck('post_id');

        if ($postIds->isEmpty()) {
            return [];
        }

        $posts = Post::query()
            ->whereIn('id', $postIds)
            ->get(['id', 'embedding', 'embedding_model'])
            ->keyBy('id');
        $history = [];

        foreach ($postIds as $postId) {
            $post = $posts->get($postId);
            $vector = $post ? $this->vectors->parse($post->getRawOriginal('embedding')) : null;

            if ($post && $vector !== null) {
                $history[] = [
                    'model' => (string) $post->embedding_model,
                    'vector' => $vector,
                ];
            }
        }

        return $history;
    }

    /**
     * @param  Collection<int, Post>  $candidates
     * @return array<int, true>
     */
    private function reactedPostIds(User $viewer, Collection $candidates): array
    {
        if ($candidates->isEmpty()) {
            return [];
        }

        return Interaction::query()
            ->where('user_id', $viewer->id)
            ->where('type', 'reaction')
            ->whereIn('post_id', $candidates->modelKeys())
            ->pluck('post_id')
            ->mapWithKeys(fn (int $postId): array => [$postId => true])
            ->all();
    }

    /**
     * @param  list<array{model: string, vector: list<float>}>  $history
     */
    private function semanticSimilarity(Post $candidate, array $history): float
    {
        $candidateVector = $this->vectors->parse($candidate->getRawOriginal('embedding'));

        if ($candidateVector === null) {
            return 0.5;
        }

        $maximum = null;

        foreach ($history as $historyItem) {
            if ($historyItem['model'] !== $candidate->embedding_model) {
                continue;
            }

            $similarity = $this->vectors->normalizedCosine($candidateVector, $historyItem['vector']);

            if ($similarity !== null && ($maximum === null || $similarity > $maximum)) {
                $maximum = $similarity;
            }
        }

        return $maximum ?? 0.5;
    }
}
