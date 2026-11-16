<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class ProvinceBoundaryController extends Controller
{
    public function show(): JsonResponse
    {
        try {
            $geoJson = Cache::remember('risk-map.province-boundaries.irbi-2025', now()->addHours(12), function (): array {
                $response = Http::acceptJson()
                    ->connectTimeout(5)
                    ->timeout(25)
                    ->retry([250, 750], 0, function (Throwable $exception): bool {
                        return $exception instanceof ConnectionException;
                    })
                    ->get(config('risk_map.irbi_2025.province_boundary_query_url'), [
                        'where' => '1=1',
                        'outFields' => 'WADMPR',
                        'returnGeometry' => 'true',
                        'outSR' => '4326',
                        'maxAllowableOffset' => '0.005',
                        'geometryPrecision' => '5',
                        'f' => 'geojson',
                    ])
                    ->throw();

                $geoJson = $response->json();

                if (! is_array($geoJson) || ! isset($geoJson['features']) || ! is_array($geoJson['features'])) {
                    throw new \UnexpectedValueException('InaRISK mengembalikan format batas provinsi yang tidak dikenali.');
                }

                return $geoJson;
            });

            return response()->json($geoJson);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Layanan batas provinsi InaRISK/BNPB belum dapat dijangkau. Coba muat ulang beberapa saat lagi.',
            ], 503);
        }
    }
}
