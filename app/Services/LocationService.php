<?php

namespace App\Services;

use InvalidArgumentException;

class LocationService
{
    /** @return array{valid: bool, latitude: ?float, longitude: ?float, errors: array<string, string>} */
    public function validateCoordinates(mixed $latitude, mixed $longitude): array
    {
        $errors = [];
        $validLatitude = is_numeric($latitude) && is_finite((float) $latitude);
        $validLongitude = is_numeric($longitude) && is_finite((float) $longitude);

        if (! $validLatitude) {
            $errors['latitude'] = 'Latitude harus berupa angka terbatas antara -90 dan 90.';
        } elseif ((float) $latitude < -90 || (float) $latitude > 90) {
            $errors['latitude'] = 'Latitude harus berada antara -90 dan 90.';
        }

        if (! $validLongitude) {
            $errors['longitude'] = 'Longitude harus berupa angka terbatas antara -180 dan 180.';
        } elseif ((float) $longitude < -180 || (float) $longitude > 180) {
            $errors['longitude'] = 'Longitude harus berada antara -180 dan 180.';
        }

        return [
            'valid' => $errors === [],
            'latitude' => $errors === [] ? (float) $latitude : null,
            'longitude' => $errors === [] ? (float) $longitude : null,
            'errors' => $errors,
        ];
    }

    public function distanceInKilometers(float $latitudeA, float $longitudeA, float $latitudeB, float $longitudeB): float
    {
        foreach ([[$latitudeA, $longitudeA], [$latitudeB, $longitudeB]] as [$latitude, $longitude]) {
            if (! $this->validateCoordinates($latitude, $longitude)['valid']) {
                throw new InvalidArgumentException('Jarak hanya dapat dihitung dari koordinat yang valid.');
            }
        }

        $earthRadiusKilometers = 6371.0088;
        $latitudeDelta = deg2rad($latitudeB - $latitudeA);
        $longitudeDelta = deg2rad($longitudeB - $longitudeA);
        $haversine = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($latitudeA)) * cos(deg2rad($latitudeB)) * sin($longitudeDelta / 2) ** 2;

        return 2 * $earthRadiusKilometers * asin(min(1, sqrt($haversine)));
    }
}
