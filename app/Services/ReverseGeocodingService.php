<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class ReverseGeocodingService
{
    /**
     * Kategori OpenStreetMap yang diperlakukan sebagai nama tempat (POI),
     * bukan nama jalan atau wilayah administratif.
     *
     * @var list<string>
     */
    private const PLACE_CATEGORIES = [
        'amenity',
        'shop',
        'tourism',
        'leisure',
        'historic',
        'office',
        'craft',
        'healthcare',
        'building',
    ];

    /**
     * @return array{label: string, detail: ?string, place_name: ?string, display_name: ?string, category: ?string, source: string}|null
     */
    public function reverse(float $latitude, float $longitude): ?array
    {
        $cacheKey = sprintf(
            'geocode:reverse:%s:%s',
            number_format($latitude, 5, '.', ''),
            number_format($longitude, 5, '.', ''),
        );

        if (Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);

            return is_array($cached) && $cached !== [] ? $cached : null;
        }

        $result = $this->fetch($latitude, $longitude);
        Cache::put($cacheKey, $result ?? [], $result === null ? now()->addMinutes(5) : now()->addDay());

        return $result;
    }

    /**
     * @return array{label: string, detail: ?string, place_name: ?string, display_name: ?string, category: ?string, source: string}|null
     */
    private function fetch(float $latitude, float $longitude): ?array
    {
        try {
            $response = Http::timeout((int) config('services.geocoding.timeout', 6))
                ->connectTimeout(3)
                ->withHeaders([
                    'User-Agent' => (string) config('services.geocoding.user_agent'),
                    'Accept-Language' => 'id,en;q=0.8',
                ])
                ->acceptJson()
                ->get(rtrim((string) config('services.geocoding.base_url'), '/').'/reverse', [
                    'format' => 'jsonv2',
                    'lat' => $latitude,
                    'lon' => $longitude,
                    'zoom' => 18,
                    'addressdetails' => 1,
                    'accept-language' => 'id',
                ]);
        } catch (ConnectionException) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $payload = $response->json();

        if (! is_array($payload) || ($payload['error'] ?? false)) {
            return null;
        }

        $address = is_array($payload['address'] ?? null) ? $payload['address'] : [];
        $displayName = is_string($payload['display_name'] ?? null) ? trim($payload['display_name']) : null;
        $category = is_string($payload['category'] ?? null) ? $payload['category'] : null;
        $name = is_string($payload['name'] ?? null) ? trim($payload['name']) : '';

        if ($name !== '' && in_array($category, self::PLACE_CATEGORIES, true)) {
            return [
                'label' => $name,
                'detail' => $this->composeDetail($address) ?: $displayName,
                'place_name' => $name,
                'display_name' => $displayName,
                'category' => $category,
                'source' => 'OpenStreetMap',
            ];
        }

        $street = $this->firstValue($address, ['road', 'pedestrian', 'footway', 'path']);

        if ($street !== null) {
            return [
                'label' => $street,
                'detail' => $this->composeDetail($address, ['road', 'pedestrian', 'footway', 'path']) ?: null,
                'place_name' => null,
                'display_name' => $displayName,
                'category' => $category,
                'source' => 'OpenStreetMap',
            ];
        }

        $label = $name !== '' ? $name : $this->firstSegment($displayName);

        if ($label === null) {
            return null;
        }

        return [
            'label' => $label,
            'detail' => $this->composeDetail($address) ?: null,
            'place_name' => null,
            'display_name' => $displayName,
            'category' => $category,
            'source' => 'OpenStreetMap',
        ];
    }

    /**
     * @param  array<string, mixed>  $address
     * @param  list<string>  $excluded
     */
    private function composeDetail(array $address, array $excluded = []): string
    {
        $parts = [];

        foreach (['road', 'pedestrian', 'neighbourhood', 'hamlet', 'suburb', 'village', 'town', 'city', 'municipality', 'county', 'state', 'postcode'] as $key) {
            if (in_array($key, $excluded, true)) {
                continue;
            }

            $value = $address[$key] ?? null;

            if (! is_string($value) || trim($value) === '') {
                continue;
            }

            $value = trim($value);

            if (! in_array($value, $parts, true)) {
                $parts[] = $value;
            }
        }

        return implode(', ', $parts);
    }

    /**
     * @param  array<string, mixed>  $address
     * @param  list<string>  $keys
     */
    private function firstValue(array $address, array $keys): ?string
    {
        foreach ($keys as $key) {
            $value = $address[$key] ?? null;

            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return null;
    }

    private function firstSegment(?string $displayName): ?string
    {
        if ($displayName === null || $displayName === '') {
            return null;
        }

        $segment = trim(explode(',', $displayName)[0]);

        return $segment !== '' ? $segment : null;
    }
}
