<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\FeedRequest;
use App\Services\FeedService;
use Illuminate\Http\JsonResponse;

class FeedController extends Controller
{
    public function __invoke(FeedRequest $request, FeedService $feedService): JsonResponse
    {
        return response()->json(
            $feedService->forUser($request->user(), (int) $request->validated('page', 1))
        );
    }
}
