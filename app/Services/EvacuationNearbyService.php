<?php

namespace App\Services;

use App\Models\EvacuationPost;
use Illuminate\Database\Eloquent\Collection;

class EvacuationNearbyService
{
    public function __construct(private readonly LocationService $locationService) {}

    /** @return Collection<int, EvacuationPost> */
    public function search(float $latitude, float $longitude, float $radiusKm): Collection
    {
        $latitudeDelta = $radiusKm / 111.32;
        $longitudeDelta = $radiusKm / (111.32 * max(cos(deg2rad($latitude)), 0.01));

        return EvacuationPost::query()
            ->with(['metadata', 'externalRecords'])
            ->publiclyAvailable()
            ->whereBetween('latitude', [max(-90, $latitude - $latitudeDelta), min(90, $latitude + $latitudeDelta)])
            ->whereBetween('longitude', [max(-180, $longitude - $longitudeDelta), min(180, $longitude + $longitudeDelta)])
            ->get()
            ->map(function (EvacuationPost $post) use ($latitude, $longitude, $radiusKm): ?EvacuationPost {
                $distance = $this->locationService->distanceInKilometers(
                    $latitude,
                    $longitude,
                    (float) $post->latitude,
                    (float) $post->longitude,
                );

                if ($distance > $radiusKm) {
                    return null;
                }

                $post->setAttribute('distance_km', round($distance, 3));

                return $post;
            })
            ->filter()
            ->sortBy('distance_km')
            ->values();
    }
}
