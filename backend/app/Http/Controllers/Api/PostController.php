<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\EmbeddingServiceException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePostRequest;
use App\Http\Resources\PostResource;
use App\Services\AuthenticityScorer;
use App\Services\EmbeddingClient;
use Illuminate\Http\JsonResponse;

class PostController extends Controller
{
    public function store(
        StorePostRequest $request,
        EmbeddingClient $embeddingClient,
        AuthenticityScorer $authenticityScorer,
    ): JsonResponse {
        $validated = $request->validated();

        try {
            $embedding = $embeddingClient->embed($validated['text']);
        } catch (EmbeddingServiceException $exception) {
            report($exception);

            return response()->json([
                'message' => 'Embedding service is unavailable.',
            ], 503);
        }

        $post = $request->user()->posts()->create([
            'text' => $validated['text'],
            'image_url' => $validated['image_url'] ?? null,
            'authenticity_score' => $authenticityScorer->score($validated['text']),
            'embedding' => $embedding->toPgVector(),
            'embedding_model' => $embedding->model,
        ]);

        return (new PostResource($post->load('author')))
            ->response()
            ->setStatusCode(201);
    }
}
