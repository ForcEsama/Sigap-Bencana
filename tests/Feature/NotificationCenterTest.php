<?php

namespace Tests\Feature;

use App\Models\EarlyWarning;
use App\Models\SosRequest;
use App\Models\User;
use App\Services\BmkgEarthquakeService;
use App\Services\BmkgNowcastService;
use App\Services\BnpbNewsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    private string $temporaryPath;

    protected function setUp(): void
    {
        parent::setUp();
        config(['logging.default' => 'null']);
        $this->temporaryPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'sigap-notifications-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($this->temporaryPath.DIRECTORY_SEPARATOR.'views');
        config(['view.compiled' => $this->temporaryPath.DIRECTORY_SEPARATOR.'views']);
        $this->mockExternalFeeds();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->temporaryPath);
        parent::tearDown();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
    }

    public function test_recent_endpoint_returns_only_the_signed_in_users_notifications(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $owner->notifications()->create(['title' => 'Notifikasi saya', 'message' => 'Teks saya.', 'type' => 'activity']);
        $other->notifications()->create(['title' => 'Notifikasi orang lain', 'message' => 'Jangan tampil.', 'type' => 'activity']);

        $this->actingAs($owner)
            ->getJson(route('notifications.recent'))
            ->assertOk()
            ->assertJsonCount(1, 'notifications')
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('notifications.0.title', 'Notifikasi saya')
            ->assertJsonPath('notifications.0.url', route('notifications.index', ['filter' => 'activity']))
            ->assertJsonMissing(['title' => 'Notifikasi orang lain']);
    }

    public function test_recent_endpoint_hides_sos_activity_when_its_request_is_deleted(): void
    {
        $user = User::factory()->create();
        $sosRequest = SosRequest::query()->create([
            'user_id' => $user->id,
            'disaster_type' => 'gempa',
            'latitude' => '-0.9500000',
            'longitude' => '100.3500000',
            'urgency_level' => 'high',
            'status' => 'sent',
            'requested_at' => now(),
        ]);
        $user->notifications()->create([
            'title' => 'Permintaan SOS tercatat di aplikasi',
            'message' => 'Permintaan SOS #'.$sosRequest->id.' berhasil dicatat.',
            'type' => 'activity',
            'related_type' => 'sos_request',
            'related_id' => $sosRequest->id,
        ]);

        DB::table('sos_requests')->where('id', $sosRequest->id)->delete();

        $this->actingAs($user)
            ->getJson(route('notifications.recent'))
            ->assertOk()
            ->assertJsonCount(0, 'notifications')
            ->assertJsonPath('unread_count', 0);
    }

    public function test_recent_endpoint_redirects_guests_to_login(): void
    {
        $this->get(route('notifications.recent'))->assertRedirect(route('login'));
    }

    public function test_admin_can_create_a_test_notification(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $response = $this->actingAs($admin)
            ->postJson(route('notifications.test'))
            ->assertCreated();

        $response->assertJsonPath('notification.title', 'Notifikasi uji')
            ->assertJsonPath('notification.unread', true)
            ->assertJsonPath('notification.category', 'information')
            ->assertJsonPath('notification.source', 'SIGAP BENCANA')
            ->assertJsonPath('notification.external', false)
            ->assertJsonPath('notification.url', route('notifications.index', ['filter' => 'information']));
        $this->assertIsString($response->json('notification.key'));
        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'title' => 'Notifikasi uji',
            'type' => 'information',
        ]);
    }

    public function test_non_admin_cannot_create_a_test_notification(): void
    {
        $user = User::factory()->create(['role' => 'masyarakat']);

        $this->actingAs($user)
            ->postJson(route('notifications.test'))
            ->assertForbidden();

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_guest_cannot_create_a_test_notification(): void
    {
        $this->postJson(route('notifications.test'))->assertUnauthorized();

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_recent_feed_includes_warning_information_and_activity_near_the_user(): void
    {
        $user = User::factory()->create(['province' => 'Sumatera Barat', 'regency_city' => 'Kota Padang']);
        $user->notifications()->create([
            'title' => 'Laporan saya diperbarui',
            'message' => 'Status laporan berubah.',
            'type' => 'activity',
        ]);
        $warning = EarlyWarning::query()->create([
            'title' => 'Peringatan hujan wilayah pengguna',
            'disaster_type' => 'banjir',
            'description' => 'Wilayah Kota Padang berpotensi hujan lebat.',
            'severity' => 'Severe',
            'affected_area' => 'Kota Padang',
            'source' => 'BMKG',
            'starts_at' => now()->subMinute(),
            'expires_at' => now()->addHour(),
            'status' => 'published',
        ]);
        $warning->sourceMetadata()->create([
            'source_identifier' => 'near-warning',
            'source_url' => 'https://www.bmkg.go.id/alerts/near-warning',
            'source_published_at' => now()->subMinute(),
        ]);
        $warning->affectedDistricts()->create([
            'district_code' => '1371',
            'district_name' => 'KOTA PADANG',
            'province_name' => 'SUMATERA BARAT',
        ]);
        $unrelatedWarning = EarlyWarning::query()->create([
            'title' => 'Peringatan gempa wilayah lain',
            'disaster_type' => 'gempa',
            'description' => 'Wilayah Jawa Barat.',
            'severity' => 'Severe',
            'affected_area' => 'Kota Bandung',
            'source' => 'BMKG',
            'starts_at' => now()->subMinute(),
            'expires_at' => now()->addHour(),
            'status' => 'published',
        ]);
        $unrelatedWarning->sourceMetadata()->create([
            'source_identifier' => 'far-warning',
            'source_url' => 'https://www.bmkg.go.id/alerts/far-warning',
            'source_published_at' => now()->subMinute(),
        ]);
        $unrelatedWarning->affectedDistricts()->create([
            'district_code' => '3273',
            'district_name' => 'KOTA BANDUNG',
            'province_name' => 'JAWA BARAT',
        ]);
        $this->mockExternalFeedsWith(
            [[
                'title' => 'Peringatan angin Sumatera Barat',
                'summary' => 'Angin kencang diperkirakan terjadi.',
                'region' => 'Sumatera Barat',
                'source_url' => 'https://www.bmkg.go.id/alerts/nowcast/id/near_alert.xml',
                'published_at' => now()->toIso8601String(),
                'expires' => now()->addHour()->toIso8601String(),
            ], [
                'title' => 'Peringatan angin Jawa Barat',
                'summary' => 'Tidak berkaitan dengan pengguna.',
                'region' => 'Jawa Barat',
                'source_url' => 'https://www.bmkg.go.id/alerts/nowcast/id/far_alert.xml',
                'published_at' => now()->toIso8601String(),
                'expires' => now()->addHour()->toIso8601String(),
            ]],
            [[
                'event_key' => 'near-earthquake',
                'title' => 'Gempa M 5.2',
                'region' => 'Sumatera Barat',
                'summary' => 'Gempa dirasakan di Padang.',
                'occurred_at' => now()->toIso8601String(),
                'source_url' => 'https://data.bmkg.go.id/DataMKG/TEWS/gempaterkini.json',
            ], [
                'event_key' => 'far-earthquake',
                'title' => 'Gempa M 6.0',
                'region' => 'Papua',
                'summary' => 'Gempa di luar wilayah pengguna.',
                'occurred_at' => now()->toIso8601String(),
                'source_url' => 'https://data.bmkg.go.id/DataMKG/TEWS/autogempa.json',
            ]],
        );

        $response = $this->actingAs($user)
            ->getJson(route('notifications.recent'))
            ->assertOk()
            ->assertJsonCount(4, 'notifications')
            ->assertJsonMissing(['title' => 'Peringatan angin Jawa Barat'])
            ->assertJsonMissing(['title' => 'Peringatan gempa wilayah lain'])
            ->assertJsonMissing(['title' => 'Gempa M 6.0']);

        $categories = collect($response->json('notifications'))->pluck('category')->all();
        $this->assertContains('warning', $categories);
        $this->assertContains('information', $categories);
        $this->assertContains('activity', $categories);
        $response->assertJsonFragment(['title' => 'Peringatan angin Sumatera Barat', 'external' => true])
            ->assertJsonFragment(['title' => 'Peringatan hujan wilayah pengguna'])
            ->assertJsonFragment(['title' => 'Laporan saya diperbarui', 'external' => false]);
    }

    public function test_recent_feed_skips_external_items_when_the_user_has_no_region(): void
    {
        $user = User::factory()->create(['province' => null, 'regency_city' => null]);
        $user->notifications()->create(['title' => 'Aktivitas akun', 'message' => 'Teks.', 'type' => 'activity']);
        $this->mockExternalFeedsWith(
            [[
                'title' => 'Peringatan nasional',
                'summary' => 'Ringkasan.',
                'region' => 'Indonesia',
                'source_url' => 'https://www.bmkg.go.id/alerts/nowcast/id/national_alert.xml',
                'published_at' => now()->toIso8601String(),
                'expires' => now()->addHour()->toIso8601String(),
            ]],
            [],
        );

        $this->actingAs($user)
            ->getJson(route('notifications.recent'))
            ->assertOk()
            ->assertJsonCount(1, 'notifications')
            ->assertJsonPath('notifications.0.category', 'activity')
            ->assertJsonMissing(['title' => 'Peringatan nasional']);
    }

    public function test_bell_renders_popup_hooks_without_the_test_action_for_non_admins(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('data-notification-bell', false)
            ->assertSee('data-notification-panel', false)
            ->assertSee('data-notification-popup', false)
            ->assertSee('data-notification-popup-category', false)
            ->assertSee('data-notification-popup-source', false)
            ->assertSee(route('notifications.recent'), false)
            ->assertDontSee(route('notifications.test'), false);
    }

    public function test_admin_bell_exposes_the_test_notification_action(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee(route('notifications.test'), false)
            ->assertSee('Uji notifikasi');
    }

    public function test_notification_page_exposes_optimistic_mark_read_hooks(): void
    {
        $user = User::factory()->create();
        $user->notifications()->create([
            'title' => 'Aktivitas baru',
            'message' => 'Teks aktivitas.',
            'type' => 'activity',
        ]);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('data-unread="true"', false)
            ->assertSee('class="mark-read-form"', false)
            ->assertSee('id="mark-all-form"', false);
    }

    public function test_notification_page_shows_empty_state_without_fabricated_items(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Notifikasi')
            ->assertSee('Belum ada notifikasi pada kategori ini.')
            ->assertDontSee('3 belum dibaca');
    }

    public function test_list_and_unread_count_are_scoped_to_the_signed_in_user(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $owner->notifications()->create(['title' => 'Aktivitas milik saya', 'message' => 'Teks akun sendiri.', 'type' => 'activity']);
        $other->notifications()->create(['title' => 'Isi rahasia akun lain', 'message' => 'Jangan tampilkan ini.', 'type' => 'activity']);

        $this->actingAs($owner)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Aktivitas milik saya')
            ->assertSee('1 belum dibaca')
            ->assertDontSee('Isi rahasia akun lain')
            ->assertDontSee('Jangan tampilkan ini.');
    }

    public function test_filter_displays_only_the_selected_category(): void
    {
        $user = User::factory()->create();
        $user->notifications()->create(['title' => 'Aktivitas saja', 'message' => 'Aktivitas.', 'type' => 'activity']);
        $user->notifications()->create(['title' => 'Informasi saja', 'message' => 'Informasi.', 'type' => 'information']);

        $this->actingAs($user)
            ->get(route('notifications.index', ['filter' => 'information']))
            ->assertOk()
            ->assertSee('Informasi saja')
            ->assertDontSee('Aktivitas saja');
    }

    public function test_verified_external_sources_feed_warning_and_information_items_without_read_badges(): void
    {
        $fetchedAt = now()->toIso8601String();
        $this->instance(BmkgNowcastService::class, \Mockery::mock(BmkgNowcastService::class, function ($mock) use ($fetchedAt): void {
            $mock->shouldReceive('warnings')->andReturn([
                'status' => 'available', 'fetched_at' => $fetchedAt,
                'items' => [[
                    'title' => 'Peringatan Cuaca Aktif BMKG', 'summary' => 'Hujan lebat berpotensi terjadi.',
                    'region' => 'Wilayah yang tercantum sumber', 'source_url' => 'https://www.bmkg.go.id/alerts/nowcast/id/tes_alert.xml',
                    'published_at' => $fetchedAt, 'expires' => now()->addHour()->toIso8601String(),
                ]],
            ]);
        }));
        $this->instance(BmkgEarthquakeService::class, \Mockery::mock(BmkgEarthquakeService::class, function ($mock) use ($fetchedAt): void {
            $mock->shouldReceive('earthquakes')->andReturn([
                'status' => 'available', 'fetched_at' => $fetchedAt,
                'items' => [[
                    'event_key' => 'event-1', 'title' => 'Gempa M 5.1', 'region' => 'Wilayah sumber',
                    'summary' => 'Gempa tercatat oleh BMKG.', 'occurred_at' => $fetchedAt,
                    'source_url' => 'https://data.bmkg.go.id/DataMKG/TEWS/gempaterkini.json',
                ]],
            ]);
        }));
        $this->instance(BnpbNewsService::class, \Mockery::mock(BnpbNewsService::class, function ($mock) use ($fetchedAt): void {
            $mock->shouldReceive('news')->andReturn([
                'status' => 'available', 'fetched_at' => $fetchedAt,
                'items' => [[
                    'title' => 'Informasi BNPB', 'summary' => 'Informasi dari sumber BNPB.',
                    'published_at' => $fetchedAt, 'source_url' => 'https://www.bnpb.go.id/berita/informasi-uji',
                ]],
            ]);
        }));

        $user = User::factory()->create();
        $this->actingAs($user)
            ->get(route('notifications.index', ['filter' => 'warning']))
            ->assertOk()
            ->assertSee('Peringatan Cuaca Aktif BMKG')
            ->assertSee('https://www.bmkg.go.id/alerts/nowcast/id/tes_alert.xml')
            ->assertDontSee('Gempa M 5.1');

        $this->get(route('notifications.index', ['filter' => 'information']))
            ->assertOk()
            ->assertSee('Gempa M 5.1')
            ->assertSee('Informasi BNPB')
            ->assertDontSee('Peringatan Cuaca Aktif BMKG');

        $this->assertSame(0, $user->notifications()->whereNull('read_at')->count());
    }

    public function test_user_can_mark_only_their_own_notification_as_read(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $ownedNotification = $owner->notifications()->create(['title' => 'Milik saya', 'message' => 'Isi.', 'type' => 'activity']);
        $otherNotification = $other->notifications()->create(['title' => 'Milik orang lain', 'message' => 'Rahasia.', 'type' => 'activity']);

        $this->actingAs($owner)
            ->patch(route('notifications.read', $ownedNotification->id), ['filter' => 'activity'])
            ->assertRedirect(route('notifications.index', ['filter' => 'activity']));
        $this->assertNotNull($ownedNotification->fresh()->read_at);

        $this->patch(route('notifications.read', $otherNotification->id))->assertNotFound();
        $this->assertNull($otherNotification->fresh()->read_at);
    }

    public function test_mark_all_read_updates_only_the_signed_in_users_notifications(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $ownedNotification = $owner->notifications()->create(['title' => 'Milik saya', 'message' => 'Isi.', 'type' => 'activity']);
        $otherNotification = $other->notifications()->create(['title' => 'Milik orang lain', 'message' => 'Isi.', 'type' => 'activity']);

        $this->actingAs($owner)->patch(route('notifications.read-all'))->assertRedirect(route('notifications.index', ['filter' => 'all']));

        $this->assertNotNull($ownedNotification->fresh()->read_at);
        $this->assertNull($otherNotification->fresh()->read_at);
    }

    public function test_report_creation_persists_an_activity_notification_for_its_owner(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)
            ->post(route('reports.store'), [
                'disaster_type' => 'banjir',
                'address' => 'Alamat laporan',
                'latitude' => '-6.2000000',
                'longitude' => '106.8166660',
                'description' => 'Air naik.',
            ])
            ->assertRedirect(route('reports.create'));

        $this->assertDatabaseHas('notifications', [
            'user_id' => $user->id,
            'related_type' => 'disaster_report',
            'type' => 'activity',
        ]);
        $notification = $user->notifications()->firstOrFail();

        $this->get(route('notifications.index', ['filter' => 'activity']))
            ->assertOk()
            ->assertSee('Laporan bencana berhasil dicatat')
            ->assertSee(route('reports.show', $notification->related_id));
    }

    public function test_sos_submission_notifies_the_owner_without_claiming_officers_received_it(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)
            ->post(route('sos.confirm-selection'), ['disaster_type' => 'gempa'])
            ->assertRedirect(route('sos.confirm'));
        $this->get(route('sos.confirm'))->assertOk();

        $this->post(route('sos.store'), [
            'submission_key' => session('sos.submission_key'),
            'latitude' => '-0.9333000',
            'longitude' => '100.3250000',
        ])->assertRedirect(route('sos.sent', 1));

        $this->assertDatabaseHas('notifications', [
            'user_id' => $user->id,
            'related_type' => 'sos_request',
            'related_id' => 1,
            'type' => 'activity',
        ]);

        $this->get(route('notifications.index', ['filter' => 'activity']))
            ->assertOk()
            ->assertSee('Permintaan SOS tercatat di aplikasi')
            ->assertSee('tidak menyatakan petugas telah menerima permintaan.');
    }

    public function test_web_notification_feed_hides_sos_activity_when_its_request_is_deleted(): void
    {
        $user = User::factory()->create();
        $sosRequest = SosRequest::query()->create([
            'user_id' => $user->id,
            'disaster_type' => 'gempa',
            'latitude' => '-0.9500000',
            'longitude' => '100.3500000',
            'urgency_level' => 'high',
            'status' => 'sent',
            'requested_at' => now(),
        ]);
        $user->notifications()->create([
            'title' => 'Permintaan SOS tercatat di aplikasi',
            'message' => 'Permintaan SOS #'.$sosRequest->id.' berhasil dicatat.',
            'type' => 'activity',
            'related_type' => 'sos_request',
            'related_id' => $sosRequest->id,
        ]);
        $user->notifications()->create([
            'title' => 'Aktivitas yang masih berlaku',
            'message' => 'Tetap terlihat.',
            'type' => 'activity',
        ]);

        DB::table('sos_requests')->where('id', $sosRequest->id)->delete();

        $this->actingAs($user)
            ->get(route('notifications.index', ['filter' => 'activity']))
            ->assertOk()
            ->assertSee('Aktivitas yang masih berlaku')
            ->assertDontSee('Permintaan SOS tercatat di aplikasi');
    }

    public function test_source_urls_are_rendered_as_escaped_links(): void
    {
        $user = User::factory()->create();
        $user->notifications()->create([
            'title' => '<script>alert(1)</script>', 'message' => '<img src=x onerror=alert(1)>', 'type' => 'activity',
        ]);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false);
    }

    private function mockExternalFeedsWith(array $warnings, array $earthquakes, array $news = []): void
    {
        $fetchedAt = now()->toIso8601String();
        $this->instance(BmkgNowcastService::class, \Mockery::mock(BmkgNowcastService::class, function ($mock) use ($warnings, $fetchedAt): void {
            $mock->shouldReceive('warnings')->andReturn([
                'status' => $warnings === [] ? 'unavailable' : 'available',
                'fetched_at' => $fetchedAt,
                'items' => $warnings,
            ]);
        }));
        $this->instance(BmkgEarthquakeService::class, \Mockery::mock(BmkgEarthquakeService::class, function ($mock) use ($earthquakes, $fetchedAt): void {
            $mock->shouldReceive('earthquakes')->andReturn([
                'status' => $earthquakes === [] ? 'unavailable' : 'available',
                'fetched_at' => $fetchedAt,
                'items' => $earthquakes,
            ]);
        }));
        $this->instance(BnpbNewsService::class, \Mockery::mock(BnpbNewsService::class, function ($mock) use ($news, $fetchedAt): void {
            $mock->shouldReceive('news')->andReturn([
                'status' => $news === [] ? 'unavailable' : 'available',
                'fetched_at' => $fetchedAt,
                'items' => $news,
            ]);
        }));
    }

    private function mockExternalFeeds(): void
    {
        $this->instance(BmkgNowcastService::class, \Mockery::mock(BmkgNowcastService::class, function ($mock): void {
            $mock->shouldReceive('warnings')->andReturn(['status' => 'unavailable', 'items' => []]);
        }));
        $this->instance(BmkgEarthquakeService::class, \Mockery::mock(BmkgEarthquakeService::class, function ($mock): void {
            $mock->shouldReceive('earthquakes')->andReturn(['status' => 'unavailable', 'items' => []]);
        }));
        $this->instance(BnpbNewsService::class, \Mockery::mock(BnpbNewsService::class, function ($mock): void {
            $mock->shouldReceive('news')->andReturn(['status' => 'unavailable', 'items' => []]);
        }));
    }
}
