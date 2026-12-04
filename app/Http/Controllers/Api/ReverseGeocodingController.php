<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ReverseGeocodingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReverseGeocodingController extends Controller
{
    public function __construct(private readonly ReverseGeocodingService $geocoding) {}

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $result = $this->geocoding->reverse(
            (float) $validated['latitude'],
            (float) $validated['longitude'],
        );

        return response()->json(['data' => $result])
            ->header('Cache-Control', 'private, max-age=60')
            ->header('Vary', 'Accept');
    }
}
