<?php

namespace Tests\Feature;

use App\Services\BnpbNewsService;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schedule;
use Tests\TestCase;

class SyncBnpbNewsTest extends TestCase
{
    private string $temporaryPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->temporaryPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'sigap-sync-bnpb-'.bin2hex(random_bytes(6));
        (new Filesystem)->ensureDirectoryExists($this->temporaryPath.DIRECTORY_SEPARATOR.'cache');
        config([
            'cache.stores.file.path' => $this->temporaryPath.DIRECTORY_SEPARATOR.'cache',
            'cache.stores.file.lock_path' => $this->temporaryPath.DIRECTORY_SEPARATOR.'cache',
            'logging.default' => 'null',
        ]);
        Cache::purge('file');
    }

    protected function tearDown(): void
    {
        Cache::purge('file');
        (new Filesystem)->deleteDirectory($this->temporaryPath);
        parent::tearDown();
    }

    public function test_command_refreshes_bnpb_news_into_cache_even_when_fresh_cache_exists(): void
    {
        Http::fake([
            'https://www.bnpb.go.id/berita' => Http::sequence()
                ->push($this->bnpbListing('Berita Lama 6 Desember', '06 Des 2026 | 10:00 WIB'), 200)
                ->push($this->bnpbListing('Berita Terbaru 7 Desember', '07 Des 2026 | 12:02 WIB'), 200),
            'https://www.bnpb.go.id/berita/*' => Http::sequence()
                ->push($this->bnpbArticle('Berita Lama 6 Desember'), 200)
                ->push($this->bnpbArticle('Berita Terbaru 7 Desember'), 200),
        ]);

        $initial = app(BnpbNewsService::class)->news();
        $this->assertSame('Berita Lama 6 Desember', $initial['items'][0]['title']);

        $this->artisan('news:sync-bnpb')
            ->expectsOutputToContain('1 berita BNPB berhasil diperbarui ke cache.')
            ->assertSuccessful();

        $updated = app(BnpbNewsService::class)->news();
        $this->assertSame('available', $updated['status']);
        $this->assertSame('Berita Terbaru 7 Desember', $updated['items'][0]['title']);
    }

    public function test_command_retries_transient_upstream_errors_and_succeeds(): void
    {
        Http::fake([
            'https://www.bnpb.go.id/berita' => Http::sequence()
                ->push('error code: 522', 522)
                ->push($this->bnpbListing('Berita Setelah Retry', '07 Des 2026 | 12:02 WIB'), 200),
            'https://www.bnpb.go.id/berita/*' => Http::response($this->bnpbArticle('Berita Setelah Retry'), 200),
        ]);

        $this->artisan('news:sync-bnpb')
            ->expectsOutputToContain('1 berita BNPB berhasil diperbarui ke cache.')
            ->assertSuccessful();

        $cached = app(BnpbNewsService::class)->news();
        $this->assertSame('available', $cached['status']);
        $this->assertSame('Berita Setelah Retry', $cached['items'][0]['title']);
    }

    public function test_command_keeps_last_cached_copy_when_bnpb_is_unavailable(): void
    {
        Http::fake([
            'https://www.bnpb.go.id/berita' => Http::sequence()
                ->push($this->bnpbListing('Berita Cadangan', '06 Des 2026 | 19:56 WIB'), 200)
                ->push('error code: 522', 522)
                ->push('error code: 522', 522),
            'https://www.bnpb.go.id/berita/*' => Http::response($this->bnpbArticle('Berita Cadangan'), 200),
        ]);

        app(BnpbNewsService::class)->news();
        $this->travel(31)->minutes();

        $this->artisan('news:sync-bnpb')
            ->expectsOutputToContain('tetap mempertahankan 1 berita dari cache terakhir.')
            ->assertSuccessful();

        $cached = app(BnpbNewsService::class)->news();
        $this->assertSame('stale', $cached['status']);
        $this->assertSame('Berita Cadangan', $cached['items'][0]['title']);
    }

    public function test_bnpb_news_sync_is_scheduled_every_ten_minutes(): void
    {
        $this->artisan('schedule:list')->assertSuccessful();

        $event = collect(Schedule::events())->first(
            fn (Event $scheduledEvent): bool => str_contains((string) $scheduledEvent->command, 'news:sync-bnpb'),
        );

        $this->assertNotNull($event);
        $this->assertSame('*/10 * * * *', $event->expression);
    }

    public function test_news_auto_refreshes_in_background_when_cache_expires_without_running_command(): void
    {
        Http::fake([
            'https://www.bnpb.go.id/berita' => Http::sequence()
                ->push($this->bnpbListing('Berita Lama 6 Desember', '06 Des 2026 | 10:00 WIB'), 200)
                ->push($this->bnpbListing('Berita Otomatis 7 Desember', '07 Des 2026 | 12:02 WIB'), 200),
            'https://www.bnpb.go.id/berita/*' => Http::sequence()
                ->push($this->bnpbArticle('Berita Lama 6 Desember'), 200)
                ->push($this->bnpbArticle('Berita Otomatis 7 Desember'), 200),
            'https://www.bnpb.go.id/storage/app/media/thumb.jpg' => Http::response('', 200, ['Content-Type' => 'image/jpeg']),
            'https://www.bmkg.go.id/gempabumi/mitigasi/edukasi-gempabumi-tsunami' => Http::response('<html></html>', 500),
        ]);

        $initial = app(BnpbNewsService::class)->news();
        $this->assertSame('Berita Lama 6 Desember', $initial['items'][0]['title']);

        $this->travel(11)->minutes();

        $this->get(route('news-education.index'))->assertOk();

        $refreshed = app(BnpbNewsService::class)->news();
        $this->assertSame('available', $refreshed['status']);
        $this->assertSame('Berita Otomatis 7 Desember', $refreshed['items'][0]['title']);
    }

    private function bnpbListing(string $title, string $dateLabel): string
    {
        return sprintf(
            '<div class="col-md-4"><img alt="%s" src="https://www.bnpb.go.id/storage/app/media/thumb.jpg"><div class="date">%s</div><a class="tracking" data-type="news" href="https://www.bnpb.go.id/berita/uji-sinkronisasi">%s</a></div>',
            e($title),
            e($dateLabel),
            e($title),
        );
    }

    private function bnpbArticle(string $title): string
    {
        return sprintf(
            '<html><head><meta property="og:title" content="%s"><meta property="og:description" content="Ringkasan berita BNPB."></head><body><div class="detail-berita"><div class="block"><p>BNPB menyampaikan perkembangan penanganan bencana terbaru di wilayah terdampak.</p></div></div></body></html>',
            e($title),
        );
    }
}
