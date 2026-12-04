<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResponsiveLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_web_page_declares_a_mobile_viewport(): void
    {
        $guestRoutes = [
            'landing',
            'about.index',
            'help.index',
            'news-education.index',
            'disaster-alerts.index',
            'risk-map.index',
            'evacuation-posts.index',
            'emergency-contacts.index',
            'login',
            'register',
        ];

        foreach ($guestRoutes as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee('name="viewport" content="width=device-width, initial-scale=1.0"', false);
        }

        $this->actingAs(User::factory()->create());

        foreach (['home', 'sos.create', 'notifications.index', 'profile.edit', 'reports.index', 'reports.create'] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee('name="viewport" content="width=device-width, initial-scale=1.0"', false);
        }
    }

    public function test_public_pages_keep_the_account_chip_in_flow_on_phones(): void
    {
        $this->actingAs(User::factory()->create(['name' => 'Uji Responsif']))
            ->get(route('evacuation-posts.index'))
            ->assertOk()
            ->assertSee('mb-4 ml-auto flex w-fit items-center gap-2', false)
            ->assertSee('lg:fixed lg:right-4 lg:top-4 lg:z-40', false);
    }

    public function test_operational_pages_keep_the_account_chip_in_flow_on_phones(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('operational.dashboard'))
            ->assertOk()
            ->assertSee('mb-4 ml-auto flex w-fit items-center gap-2', false)
            ->assertSee('lg:fixed lg:right-4 lg:top-4 lg:z-40', false);
    }

    public function test_pages_with_a_hidden_sidebar_expose_a_mobile_menu_button(): void
    {
        foreach (['about.index', 'help.index', 'news-education.index', 'risk-map.index'] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee('aria-label="Buka menu"', false);
        }

        $this->actingAs(User::factory()->create())
            ->get(route('sos.create'))
            ->assertOk()
            ->assertSee('aria-label="Buka menu"', false);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        foreach ([
            route('operational.dashboard'),
            route('operational.warning-regions.index'),
            route('operational.evacuation-posts.index'),
            route('operational.evacuation-candidates.index'),
        ] as $url) {
            $html = $this->actingAs($admin)
                ->get($url)
                ->assertOk()
                ->getContent();

            $hasMenuButton = str_contains($html, 'aria-label="Buka menu"')
                || str_contains($html, 'aria-controls="sidebar"')
                || str_contains($html, '>Menu</button>');

            $this->assertTrue($hasMenuButton, "Operational page {$url} should expose a mobile menu button.");
        }
    }
}
