<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\EmbeddingServiceException;
use App\Http\Controllers\Controller;
use App\Http\Requests\SearchRequest;
use App\Services\SearchService;
use Illuminate\Http\JsonResponse;

class SearchController extends Controller
{
    public function __invoke(SearchRequest $request, SearchService $searchService): JsonResponse
    {
        try {
            return response()->json($searchService->search($request->validated('q')));
        } catch (EmbeddingServiceException $exception) {
            report($exception);

            return response()->json([
                'message' => 'Embedding service is unavailable.',
            ], 503);
        }
    }
}
