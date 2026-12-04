<?php

namespace Tests\Feature;

use App\Models\EarlyWarning;
use App\Models\User;
use App\Services\LocationBasedWarningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminEarlyWarningRegionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_add_multiple_official_district_codes_and_location_matching_uses_them(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $warning = $this->createWarning();

        $this->actingAs($admin)
            ->post(route('operational.warning-regions.store', $warning), [
                'district_codes' => ['1101', '1102'],
                'district_name' => 'Browser-supplied fake label',
            ])
            ->assertRedirect(route('operational.warning-regions.index', ['warning_id' => $warning->id]))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('early_warning_affected_districts', [
            'early_warning_id' => $warning->id,
            'district_code' => '1101',
            'district_name' => 'SIMEULUE',
            'province_name' => 'ACEH',
        ]);
        $this->assertDatabaseHas('early_warning_affected_districts', [
            'early_warning_id' => $warning->id,
            'district_code' => '1102',
        ]);

        $result = app(LocationBasedWarningService::class)->forDistrict('1101');

        $this->assertSame('available', $result['status']);
        $this->assertCount(1, $result['items']);
        $this->assertSame($warning->title, $result['items'][0]['title']);
        $this->assertSame('exact_district_code_match', $result['items'][0]['match_reason']);
    }

    public function test_admin_can_remove_only_the_region_association_without_deleting_warning_or_source(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $warning = $this->createWarning();
        $association = $warning->affectedDistricts()->create([
            'district_code' => '1101',
            'district_name' => 'SIMEULUE',
            'province_name' => 'ACEH',
        ]);

        $this->actingAs($admin)
            ->delete(route('operational.warning-regions.destroy', [$warning->id, $association->district_code]))
            ->assertRedirect(route('operational.warning-regions.index', ['warning_id' => $warning->id]))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('early_warning_affected_districts', ['id' => $association->id]);
        $this->assertDatabaseHas('early_warnings', ['id' => $warning->id, 'title' => $warning->title]);
        $this->assertDatabaseHas('early_warning_sources', ['early_warning_id' => $warning->id]);
    }

    public function test_non_admin_users_cannot_view_or_change_warning_regions(): void
    {
        $warning = $this->createWarning();
        $association = $warning->affectedDistricts()->create([
            'district_code' => '1101',
            'district_name' => 'SIMEULUE',
            'province_name' => 'ACEH',
        ]);

        foreach (['masyarakat', 'petugas_lapangan'] as $role) {
            $user = User::factory()->create(['role' => $role, 'is_active' => true]);

            $this->actingAs($user)
                ->get(route('operational.warning-regions.index'))
                ->assertForbidden();
            $this->actingAs($user)
                ->post(route('operational.warning-regions.store', $warning), ['district_codes' => ['1102']])
                ->assertForbidden();
            $this->actingAs($user)
                ->delete(route('operational.warning-regions.destroy', [$warning->id, $association->district_code]))
                ->assertForbidden();
        }

        $this->assertDatabaseCount('early_warning_affected_districts', 1);
    }

    public function test_admin_api_lists_warnings_and_manages_regions_using_irbi_codes(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $warning = $this->createWarning();

        $this->actingAs($admin)->getJson('/api/v1/operations/early-warnings')
            ->assertOk()->assertJsonPath('data.0.id', $warning->id);
        $this->getJson('/api/v1/operations/early-warnings/'.$warning->id.'/districts')
            ->assertOk()->assertJsonStructure(['data' => ['linked', 'available']]);
        $this->postJson('/api/v1/operations/early-warnings/'.$warning->id.'/districts', ['district_codes' => ['1101']])
            ->assertCreated()->assertJsonPath('data.0.district_name', 'SIMEULUE');

        $this->deleteJson('/api/v1/operations/early-warnings/'.$warning->id.'/districts/1101')->assertOk();
        $this->assertDatabaseMissing('early_warning_affected_districts', ['early_warning_id' => $warning->id, 'district_code' => '1101']);
        $this->assertDatabaseHas('early_warnings', ['id' => $warning->id]);
    }

    public function test_non_admin_roles_cannot_access_admin_warning_api(): void
    {
        $warning = $this->createWarning();
        foreach (['masyarakat', 'petugas_lapangan'] as $role) {
            $user = User::factory()->create(['role' => $role, 'is_active' => true]);
            $this->actingAs($user)->getJson('/api/v1/operations/early-warnings')->assertForbidden();
            $this->postJson('/api/v1/operations/early-warnings/'.$warning->id.'/districts', ['district_codes' => ['1101']])->assertForbidden();
        }
    }

    public function test_codes_outside_the_irbi_catalog_and_duplicate_codes_are_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $warning = $this->createWarning();

        $this->actingAs($admin)
            ->from(route('operational.warning-regions.index', ['warning_id' => $warning->id]))
            ->post(route('operational.warning-regions.store', $warning), ['district_codes' => ['999999']])
            ->assertSessionHasErrors('district_codes.0');

        $this->post(route('operational.warning-regions.store', $warning), ['district_codes' => ['1101', '1101']])
            ->assertSessionHasErrors('district_codes.1');

        $warning->affectedDistricts()->create([
            'district_code' => '1101',
            'district_name' => 'SIMEULUE',
            'province_name' => 'ACEH',
        ]);
        $this->post(route('operational.warning-regions.store', $warning), ['district_codes' => ['1101']])
            ->assertSessionHasErrors('district_codes.0');

        $this->assertDatabaseCount('early_warning_affected_districts', 1);
    }

    public function test_admin_interface_lists_warnings_and_linked_regions(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $warning = $this->createWarning();
        $warning->affectedDistricts()->create([
            'district_code' => '1101',
            'district_name' => 'SIMEULUE',
            'province_name' => 'ACEH',
        ]);

        $this->actingAs($admin)
            ->get(route('operational.warning-regions.index', ['warning_id' => $warning->id]))
            ->assertOk()
            ->assertSee($warning->title)
            ->assertSee('SIMEULUE')
            ->assertSee('Filter provinsi');
    }

    public function test_account_header_stays_in_flow_on_phones_and_floats_on_desktop(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('operational.warning-regions.index'))
            ->assertOk()
            ->assertSee('aria-label="Akun dan notifikasi"', false)
            ->assertSee('Akun dan notifikasi')
            ->assertSee($admin->name)
            ->assertSee('mb-4 ml-auto flex w-fit items-center gap-2', false)
            ->assertSee('lg:fixed lg:right-4 lg:top-4 lg:z-40', false);
    }

    private function createWarning(): EarlyWarning
    {
        $warning = EarlyWarning::query()->create([
            'title' => 'Peringatan resmi uji wilayah',
            'disaster_type' => 'cuaca',
            'description' => 'Peringatan aktif untuk pengujian asosiasi wilayah.',
            'severity' => 'Severe',
            'affected_area' => 'Area sumber tidak diubah.',
            'source' => 'BMKG - Peringatan Dini Cuaca',
            'starts_at' => now()->subMinute(),
            'expires_at' => now()->addHour(),
            'status' => 'published',
        ]);
        $warning->sourceMetadata()->create([
            'source_identifier' => 'warning-region-test-'.$warning->id,
            'source_url' => 'https://www.bmkg.go.id/alerts/nowcast/id/REGION_alert.xml',
            'source_published_at' => now()->subMinutes(2),
            'urgency' => 'Immediate',
        ]);

        return $warning;
    }
}
