<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\LocationAnalysisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocationAnalysisController extends Controller
{
    public function __construct(private readonly LocationAnalysisService $locationAnalysis) {}

    public function __invoke(Request $request): JsonResponse
    {
        $availableYears = array_map('intval', array_keys(config('risk_map.irbi_years', [2025 => []])));
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'year' => ['sometimes', 'integer', Rule::in($availableYears)],
        ]);

        $result = $this->locationAnalysis->analyze(
            $validated['latitude'],
            $validated['longitude'],
            (int) ($validated['year'] ?? 2025),
        );

        return response()->json(['data' => $result])
            ->header('Cache-Control', 'no-store, private')
            ->header('Vary', 'Accept');
    }
}
