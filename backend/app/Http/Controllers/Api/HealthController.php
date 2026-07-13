<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        try {
            DB::select('SELECT 1');
            $databaseStatus = 'connected';
            $statusCode = 200;
        } catch (Throwable) {
            $databaseStatus = 'unavailable';
            $statusCode = 503;
        }

        return response()->json([
            'authenticated_user_id' => $request->user()->id,
            'database_status' => $databaseStatus,
            'laravel_version' => app()->version(),
        ], $statusCode);
    }
}
