<?php

namespace App\Services;

class StructuredWarningMatcher
{
    /** @param list<array<string, mixed>> $warnings
     * @return array{status: string, items: list<array<string, mixed>>, unmatchable_count: int, unstructured_count: int, reason: ?string}
     */
    public function match(array $warnings, ?string $districtCode, bool $sourceAvailable): array
    {
        if (! $sourceAvailable) {
            return [
                'status' => 'unavailable',
                'items' => [],
                'unmatchable_count' => 0,
                'unstructured_count' => 0,
                'reason' => 'structured_warning_source_unavailable',
            ];
        }

        if ($districtCode === null || $districtCode === '') {
            $unstructuredCount = count(array_filter(
                $warnings,
                static function (array $warning): bool {
                    $codes = $warning['affected_district_codes'] ?? null;

                    return ! is_array($codes) || $codes === [];
                },
            ));

            return [
                'status' => 'location_unavailable',
                'items' => [],
                'unmatchable_count' => count($warnings),
                'unstructured_count' => $unstructuredCount,
                'reason' => 'administrative_code_unavailable',
            ];
        }

        $items = [];
        $unmatchableCount = 0;
        foreach ($warnings as $warning) {
            $codes = $warning['affected_district_codes'] ?? null;
            if (! is_array($codes) || $codes === []) {
                $unmatchableCount++;

                continue;
            }

            $normalizedCodes = array_map('strval', $codes);
            if (in_array($districtCode, $normalizedCodes, true)) {
                $items[] = [...$warning, 'match_reason' => 'exact_district_code_match'];
            }
        }

        $allWarningsUnstructured = $unmatchableCount === count($warnings) && $warnings !== [];

        return [
            'status' => $allWarningsUnstructured ? 'unavailable' : 'available',
            'items' => $items,
            'unmatchable_count' => $unmatchableCount,
            'unstructured_count' => $unmatchableCount,
            'reason' => $allWarningsUnstructured
                ? 'structured_affected_area_codes_unavailable'
                : ($warnings === []
                    ? 'no_active_warnings'
                    : ($items === [] ? 'no_matching_warning' : null)),
        ];
    }
}
