<?php

namespace Tests\Feature;

use App\Models\EvacuationPost;
use App\Models\ExternalDataSource;
use App\Models\ExternalEvacuationRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvacuationPostPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_browse_evacuation_posts(): void
    {
        $this->get(route('evacuation-posts.index'))
            ->assertOk()
            ->assertSee('id="sidebar"', false)
            ->assertSee('Kontak Darurat')
            ->assertSee('Masuk');
    }

    public function test_floating_account_control_shows_signed_in_account(): void
    {
        $user = User::factory()->create(['name' => 'Uji Bar']);

        $this->actingAs($user)
            ->get(route('evacuation-posts.index'))
            ->assertOk()
            ->assertSee('aria-label="Akun dan notifikasi"', false)
            ->assertSee('mb-4 ml-auto flex w-fit items-center gap-2', false)
            ->assertSee('lg:fixed lg:right-4 lg:top-4', false)
            ->assertSee('Uji Bar');
    }

    public function test_authenticated_user_sees_published_evacuation_location(): void
    {
        $user = User::factory()->create();
        $post = EvacuationPost::query()->create([
            'name' => 'TEA A1 - Lahan Kosong di Kelurahan Batipuh Panjang',
            'address' => 'Kelurahan Batipuh Panjang, Kota Padang',
            'latitude' => -0.8215,
            'longitude' => 100.3365,
            'status' => 'available',
        ]);
        $source = ExternalDataSource::query()->create([
            'name' => 'Dokumen perencanaan TEA Kota Padang (CSV)',
            'slug' => 'padang-tea-planning-csv',
            'source_type' => 'csv',
            'is_active' => true,
        ]);
        ExternalEvacuationRecord::query()->create([
            'external_data_source_id' => $source->id,
            'evacuation_post_id' => $post->id,
            'external_record_id' => 'A1',
            'import_location_code' => 'A1',
            'record_key' => 'padang-tea:test:A1',
            'name' => $post->name,
            'address' => $post->address,
            'latitude' => $post->latitude,
            'longitude' => $post->longitude,
            'verification_status' => 'verified',
            'normalized_payload' => [
                'source_files' => [[
                    'source_document' => 'LAMP 2 - PETA JALUR EVAKUASI & TABEL IDENTIFIKASI KOTA PADANG.pdf',
                    'source_pages' => '5;14',
                ]],
            ],
        ]);

        $this->actingAs($user)
            ->get(route('evacuation-posts.index'))
            ->assertOk()
            ->assertSee('TEA A1 - Lahan Kosong di Kelurahan Batipuh Panjang')
            ->assertSee('data-csv-card="A1"', false)
            ->assertSee('Tersedia')
            ->assertSee('Lokasi dipublikasikan');
    }
}
