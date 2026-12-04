<?php

namespace App\Services;

use App\Models\EarlyWarning;
use Illuminate\Database\QueryException;

class LocationBasedWarningService
{
    public function __construct(private readonly StructuredWarningMatcher $matcher) {}

    /** @return array<string, mixed> */
    public function forDistrict(?string $districtCode): array
    {
        try {
            $warnings = EarlyWarning::query()
                ->active()
                ->with(['sourceMetadata', 'affectedDistricts'])
                ->orderByDesc('starts_at')
                ->orderByDesc('id')
                ->get()
                ->map(fn (EarlyWarning $warning): array => $this->warningData($warning))
                ->all();
        } catch (QueryException) {
            return [
                'status' => 'unavailable',
                'items' => [],
                'unmatchable_count' => 0,
                'unstructured_count' => 0,
                'reason' => 'structured_warning_store_unavailable',
            ];
        }

        return $this->matcher->match($warnings, $districtCode, true);
    }

    /** @return array<string, mixed> */
    private function warningData(EarlyWarning $warning): array
    {
        return [
            'id' => $warning->id,
            'title' => $warning->title,
            'disaster_type' => $warning->disaster_type,
            'severity' => $warning->severity,
            'urgency' => $warning->sourceMetadata?->urgency,
            'description' => $warning->description,
            'starts_at' => $warning->starts_at?->toIso8601String(),
            'expires_at' => $warning->expires_at?->toIso8601String(),
            'source' => $warning->source,
            'source_url' => $warning->sourceMetadata?->source_url,
            'source_published_at' => $warning->sourceMetadata?->source_published_at?->toIso8601String(),
            'affected_area' => $warning->affected_area,
            'affected_district_codes' => $warning->affectedDistricts
                ->pluck('district_code')
                ->map(static fn (string $code): string => $code)
                ->values()
                ->all(),
            'affected_districts' => $warning->affectedDistricts
                ->map(static fn ($district): array => [
                    'code' => $district->district_code,
                    'name' => $district->district_name,
                    'province' => $district->province_name,
                ])
                ->values()
                ->all(),
        ];
    }
}
