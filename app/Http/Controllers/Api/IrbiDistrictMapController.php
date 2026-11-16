<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\IrbiDistrictMapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class IrbiDistrictMapController extends Controller
{
    public function __construct(private readonly IrbiDistrictMapService $districtMap) {}

    public function index(Request $request): JsonResponse
    {
        $availableYears = array_map('intval', array_keys(config('risk_map.irbi_years', [2025 => []])));
        $validated = $request->validate([
            'year' => ['sometimes', 'integer', Rule::in($availableYears)],
        ]);
        $year = (int) ($validated['year'] ?? 2025);

        try {
            $featureCollection = $this->districtMap->featureCollection($year);
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 503);
        }

        if (($featureCollection['status'] ?? null) === 'unavailable') {
            return response()->json([
                'message' => $featureCollection['message'] ?? 'Data peta IRBI belum dapat dimuat. Silakan coba lagi.',
            ], 503);
        }

        return response()->json($featureCollection)
            ->header('Cache-Control', 'public, max-age=900')
            ->header('Vary', 'Accept');
    }
}
