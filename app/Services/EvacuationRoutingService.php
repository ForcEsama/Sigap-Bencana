<?php

namespace App\Services;

use App\Models\EvacuationPost;
use Illuminate\Support\Facades\Http;
use Throwable;

class EvacuationRoutingService
{
    /** @return array<string, mixed> */
    public function route(float $originLatitude, float $originLongitude, EvacuationPost $destination): array
    {
        $baseUrl = rtrim((string) config('services.routing.base_url'), '/');

        if ($baseUrl === '') {
            return ['status' => 'unavailable', 'message' => 'Penyedia rute jalan belum dikonfigurasi. Jarak terdekat yang tersedia adalah garis lurus.'];
        }

        if ($destination->latitude === null || $destination->longitude === null) {
            return ['status' => 'unavailable', 'message' => 'Tujuan belum memiliki koordinat yang dapat dirutekan.'];
        }

        try {
            $response = Http::connectTimeout(3)
                ->timeout((int) config('services.routing.timeout', 8))
                ->get($baseUrl.'/route/v1/driving/'.implode(',', [
                    $originLongitude,
                    $originLatitude,
                ]).';'.implode(',', [
                    $destination->longitude,
                    $destination->latitude,
                ]), [
                    'overview' => 'full',
                    'geometries' => 'geojson',
                    'steps' => 'false',
                ]);

            $route = $response->json('routes.0');
            if (! $response->successful() || ! is_array($route)) {
                return ['status' => 'unavailable', 'message' => 'Rute jalan belum dapat dimuat. Anda dapat membuka navigasi eksternal.'];
            }

            $geometry = $route['geometry']['coordinates'] ?? null;
            $path = [];
            if (is_array($geometry)) {
                foreach ($geometry as $point) {
                    if (! is_array($point) || ! isset($point[0], $point[1])
                        || ! is_numeric($point[0]) || ! is_numeric($point[1])) {
                        continue;
                    }
                    // OSRM GeoJSON is [longitude, latitude]; maps expect [latitude, longitude].
                    $path[] = [(float) $point[1], (float) $point[0]];
                }
            }

            return [
                'status' => 'available',
                'distance_km' => round(((float) ($route['distance'] ?? 0)) / 1000, 2),
                'duration_minutes' => round(((float) ($route['duration'] ?? 0)) / 60),
                'provider' => (string) config('services.routing.provider', 'OSRM compatible'),
                'geometry' => $path,
            ];
        } catch (Throwable) {
            return ['status' => 'unavailable', 'message' => 'Rute jalan belum dapat dimuat. Anda dapat membuka navigasi eksternal.'];
        }
    }
}
