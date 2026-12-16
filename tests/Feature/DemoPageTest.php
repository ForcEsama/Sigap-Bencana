<?php

namespace Tests\Feature;

use Tests\TestCase;

class DemoPageTest extends TestCase
{
    public function test_demo_page_renders_website_cta_and_honest_apk_fallback_when_env_is_empty(): void
    {
        config(['app.demo_apk_download_url' => null]);

        $this->get(route('demo.index'))
            ->assertOk()
            ->assertSee('Buka Demo Website')
            ->assertSee(route('landing'), false)
            ->assertSee('Unduh APK Android belum ditautkan')
            ->assertDontSee('target="_blank"', false);
    }

    public function test_demo_page_renders_apk_download_link_when_configured(): void
    {
        $apkUrl = 'https://github.com/example/sigap-bencana/releases/download/v1.0.0/sigap-bencana.apk';
        config(['app.demo_apk_download_url' => $apkUrl]);

        $this->get(route('demo.index'))
            ->assertOk()
            ->assertSee('Buka Demo Website')
            ->assertSee('Unduh APK Android')
            ->assertSee($apkUrl, false)
            ->assertDontSee('Unduh APK Android belum ditautkan');
    }

    public function test_health_endpoint_responds_ok(): void
    {
        $this->get('/up')->assertOk();
    }
}
