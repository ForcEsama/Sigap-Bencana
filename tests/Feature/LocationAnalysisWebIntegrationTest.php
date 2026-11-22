<?php

namespace Tests\Feature;

use Tests\TestCase;

class LocationAnalysisWebIntegrationTest extends TestCase
{
    public function test_risk_map_exposes_user_initiated_location_analysis_without_storing_coordinates(): void
    {
        $this->get(route('risk-map.index'))
            ->assertOk()
            ->assertSee('Analisis lokasi saya')
            ->assertSee('Gunakan lokasi saya')
            ->assertSee('Lokasi hanya digunakan setelah tombol ditekan dan tidak disimpan.')
            ->assertSee('location-analysis', false)
            ->assertSee("method: 'POST'", false)
            ->assertSee('navigator.geolocation.getCurrentPosition', false)
            ->assertDontSee('localStorage', false)
            ->assertDontSee('sessionStorage', false)
            ->assertSee('Cocok berdasarkan kode kabupaten/kota yang sama.', false)
            ->assertSee('Wilayah terdampak:', false)
            ->assertSee('Tidak ada peringatan resmi aktif saat ini.', false)
            ->assertSee('bukan nilai risiko pada titik GPS', false);
    }
}
