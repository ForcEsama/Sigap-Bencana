<?php

namespace Tests\Feature;

use App\Models\EarlyWarning;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LocationAnalysisApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_coordinates_return_administrative_irbi_and_no_active_warning_state(): void
    {
        $response = $this->postJson('/api/v1/location-analysis', [
            'latitude' => -0.9492,
            'longitude' => 100.3543,
            'year' => 2025,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'valid_coordinates')
            ->assertJsonPath('data.coordinates.validation_status', 'valid')
            ->assertJsonPath('data.administrative_area.status', 'matched')
            ->assertJsonPath('data.administrative_area.district.name', 'KOTA PADANG')
            ->assertJsonPath('data.administrative_area.province.name', 'SUMATERA BARAT')
            ->assertJsonPath('data.irbi.scope', 'district_administrative_index')
            ->assertJsonPath('data.irbi.year', 2025)
            ->assertJsonPath('data.warnings.status', 'available')
            ->assertJsonPath('data.warnings.items', [])
            ->assertJsonPath('data.warnings.reason', 'no_active_warnings')
            ->assertJsonPath('data.hazard_at_coordinate.status', 'not_available')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_location_analysis_returns_only_active_warnings_matching_exact_district_codes(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 17)->setTime(10, 0));
        $matching = $this->createWarning('district-match', ['1371', '1372']);
        $this->createWarning('other-district', ['3171']);
        $this->createWarning('expired', ['1371'], ['expires_at' => now()->subMinute()]);
        $this->createWarning('future', ['1371'], ['starts_at' => now()->addMinute()]);
        $this->createWarning('draft', ['1371'], ['status' => 'draft']);
        $this->createWarning('legacy-unstructured', null);

        $this->postJson('/api/v1/location-analysis', [
            'latitude' => -0.9492,
            'longitude' => 100.3543,
            'year' => 2025,
        ])
            ->assertOk()
            ->assertJsonPath('data.warnings.status', 'available')
            ->assertJsonPath('data.warnings.items.0.id', $matching->id)
            ->assertJsonPath('data.warnings.items.0.match_reason', 'exact_district_code_match')
            ->assertJsonPath('data.warnings.items.0.urgency', 'Immediate')
            ->assertJsonPath('data.warnings.items.0.affected_districts.0.code', '1371')
            ->assertJsonPath('data.warnings.items.0.affected_districts.0.name', 'KOTA PADANG')
            ->assertJsonPath('data.warnings.unstructured_count', 1)
            ->assertJsonCount(1, 'data.warnings.items');
    }

    public function test_active_legacy_warning_is_unavailable_and_never_matched_from_area_text(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 17)->setTime(10, 0));
        $this->createWarning('legacy-active', null, ['affected_area' => 'Padang dan sekitarnya']);

        $this->postJson('/api/v1/location-analysis', [
            'latitude' => -0.9492,
            'longitude' => 100.3543,
            'year' => 2025,
        ])
            ->assertOk()
            ->assertJsonPath('data.warnings.status', 'unavailable')
            ->assertJsonPath('data.warnings.reason', 'structured_affected_area_codes_unavailable')
            ->assertJsonPath('data.warnings.items', [])
            ->assertJsonPath('data.warnings.unstructured_count', 1);
    }

    public function test_location_analysis_does_not_write_coordinates_to_database(): void
    {
        $writeQueries = [];
        DB::listen(function (QueryExecuted $query) use (&$writeQueries): void {
            if (preg_match('/^\s*(insert|update|delete|replace)\b/i', $query->sql) === 1) {
                $writeQueries[] = $query->sql;
            }
        });

        $this->postJson('/api/v1/location-analysis', [
            'latitude' => -0.9492,
            'longitude' => 100.3543,
            'year' => 2025,
        ])->assertOk();

        $this->assertSame([], $writeQueries);
    }

    public function test_missing_coordinates_return_validation_errors(): void
    {
        $this->postJson('/api/v1/location-analysis', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['latitude', 'longitude']);
    }

    public function test_out_of_range_coordinates_return_validation_errors(): void
    {
        $this->postJson('/api/v1/location-analysis', [
            'latitude' => 90.01,
            'longitude' => 180.01,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['latitude', 'longitude']);
    }

    public function test_invalid_year_is_rejected_without_loading_location_data(): void
    {
        $this->postJson('/api/v1/location-analysis', [
            'latitude' => -6.2,
            'longitude' => 106.8,
            'year' => 2026,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('year');
    }

    /** @param list<string>|null $districtCodes
     * @param  array<string, mixed>  $overrides
     */
    private function createWarning(string $identifier, ?array $districtCodes, array $overrides = []): EarlyWarning
    {
        $warning = EarlyWarning::query()->create(array_merge([
            'title' => 'Peringatan hujan lebat',
            'disaster_type' => 'cuaca',
            'description' => 'Peringatan resmi untuk pengujian.',
            'severity' => 'Severe',
            'affected_area' => 'Wilayah terdampak terstruktur',
            'source' => 'BMKG',
            'starts_at' => now()->subMinute(),
            'expires_at' => now()->addHour(),
            'status' => 'published',
        ], $overrides));
        $warning->sourceMetadata()->create([
            'source_identifier' => $identifier,
            'source_url' => 'https://www.bmkg.go.id/alerts/'.$identifier,
            'source_published_at' => now()->subMinutes(5),
            'urgency' => 'Immediate',
        ]);

        foreach ($districtCodes ?? [] as $districtCode) {
            $warning->affectedDistricts()->create([
                'district_code' => $districtCode,
                'district_name' => $districtCode === '1371' ? 'KOTA PADANG' : 'Kabupaten terverifikasi',
                'province_name' => 'SUMATERA BARAT',
            ]);
        }

        return $warning;
    }
}
