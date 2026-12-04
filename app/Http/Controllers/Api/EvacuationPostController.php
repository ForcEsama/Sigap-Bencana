<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EvacuationPostResource;
use App\Models\EvacuationPost;
use App\Services\EvacuationNearbyService;
use App\Services\EvacuationRoutingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EvacuationPostController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $posts = EvacuationPost::query()
            ->with(['metadata', 'externalRecords'])
            ->publiclyAvailable()
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => EvacuationPostResource::collection($posts)->resolve($request),
            'planning_candidates' => [],
        ]);
    }

    public function nearby(Request $request, EvacuationNearbyService $nearbyService): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-11,6.5'],
            'longitude' => ['required', 'numeric', 'between:94.5,141.5'],
            'radius_km' => ['sometimes', 'numeric', 'between:1,100'],
        ]);
        $posts = $nearbyService->search(
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            (float) ($validated['radius_km'] ?? 25),
        );

        return response()->json([
            'data' => EvacuationPostResource::collection($posts)->resolve($request),
            'meta' => [
                'radius_km' => (float) ($validated['radius_km'] ?? 25),
                'distance_type' => 'straight_line_haversine',
                'count' => $posts->count(),
            ],
        ]);
    }

    public function directions(
        Request $request,
        int $evacuationPost,
        EvacuationRoutingService $routingService,
    ): JsonResponse {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-11,6.5'],
            'longitude' => ['required', 'numeric', 'between:94.5,141.5'],
        ]);
        $publicPost = EvacuationPost::query()
            ->publiclyAvailable()
            ->findOrFail($evacuationPost);

        return response()->json($routingService->route(
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            $publicPost,
        ));
    }
}
