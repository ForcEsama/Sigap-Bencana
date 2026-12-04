<?php

namespace Tests\Feature;

use App\Models\RiskZone;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RiskMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_only_the_basemap_and_official_inarisk_layer(): void
    {
        $this->get(route('risk-map.index'))
            ->assertOk()
            ->assertSee('OpenStreetMap')
            ->assertSee('Legenda resmi')
            ->assertSee('Peta Terpadu')
            ->assertSee('inarisk-retry', false)
            ->assertSee('inariskProxyUrl', false)
            ->assertSee('Server GIS InaRISK/BNPB sedang gangguan', false)
            ->assertSee(str_replace('/', '\\/', route('api.v1.map.risk-layers.index')), false)
            ->assertSee('unified-map-status', false)
            ->assertDontSee('Akun dan notifikasi')
            ->assertDontSee('Zona risiko lokal SIGAP BENCANA');
    }

    public function test_authenticated_user_sees_only_the_official_inarisk_map(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('risk-map.index'))
            ->assertOk()
            ->assertSee('Peta Risiko')
            ->assertSee('Akun dan notifikasi')
            ->assertSee('Legenda resmi')
            ->assertDontSee('Zona risiko lokal SIGAP BENCANA');
    }

    public function test_location_analysis_marks_the_map_the_user_is_viewing(): void
    {
        $response = $this->get(route('risk-map.index'))
            ->assertOk()
            ->assertSee('sigapUnifiedShowUserLocation', false)
            ->assertSee('Lokasi Anda ditandai pada Peta Terpadu di bawah.', false);

        $html = $response->getContent();

        $this->assertMatchesRegularExpression(
            '/const onUnifiedMap = !document\.getElementById\(.unified-map-panel.\)\.classList\.contains\(.hidden.\);/',
            $html,
        );
        $this->assertStringContainsString('if (onUnifiedMap) {', $html);
        $this->assertStringContainsString('window.sigapUnifiedShowUserLocation?.(position);', $html);
        $this->assertStringContainsString('focusUserLocationOnIrbiMap(position, district);', $html);
    }

    public function test_incomplete_risk_zone_schema_does_not_break_the_empty_state(): void
    {
        Schema::table('risk_zones', function (Blueprint $table) {
            $table->dropIndex('risk_zones_disaster_type_risk_level_index');
            $table->dropIndex('risk_zones_is_active_index');
            $table->dropColumn([
                'name',
                'disaster_type',
                'risk_level',
                'description',
                'region_name',
                'latitude',
                'longitude',
                'radius_meters',
                'source',
                'data_date',
                'is_active',
            ]);
        });

        $this->actingAs(User::factory()->create())
            ->get(route('risk-map.index'))
            ->assertOk()
            ->assertSee('Legenda resmi')
            ->assertDontSee('Data zona risiko lokal belum tersedia');
    }

    public function test_local_risk_zones_are_not_drawn_over_the_official_map(): void
    {
        $user = User::factory()->create();

        RiskZone::query()->create([
            'name' => 'Zona Risiko Uji',
            'disaster_type' => 'banjir',
            'risk_level' => 'tinggi',
            'region_name' => 'Kecamatan Uji',
            'latitude' => '-0.5000000',
            'longitude' => '100.5000000',
            'radius_meters' => 1200,
            'source' => 'Sumber Uji',
            'data_date' => '2026-10-24',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('risk-map.index'))
            ->assertOk()
            ->assertDontSee('Zona Risiko Uji')
            ->assertDontSee('Kecamatan Uji')
            ->assertDontSee('Sumber Uji')
            ->assertDontSee('Zona risiko lokal SIGAP BENCANA');
    }
}
