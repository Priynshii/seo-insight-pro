<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DesignTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('seo_insight_pro_test', DB::connection()->getDatabaseName());
    }

    public function test_login_page_has_password_toggle(): void
    {
        $this->get('/login')->assertOk()->assertSee('toggle-password', false)->assertSee('Sign in to your account');
    }

    public function test_command_menu_shows_admin_links_only_to_admin(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN])->save();
        $client = User::factory()->create();

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->assertSee('Add website')->assertSee('data-theme="dark"', false);
        $this->actingAs($client)->get('/client/dashboard')->assertOk()->assertDontSee('Add website')->assertSee('Analytics dashboard');
    }

    public function test_dashboard_has_filter_tabs_and_small_demo_badge(): void
    {
        $client = User::factory()->create();
        $client->websites()->create(['name' => 'D', 'url' => 'https://d.example/', 'data_source' => 'demo']);

        $this->actingAs($client)->get('/analytics')->assertOk()
            ->assertSee('data-table-filter="queries-table"', false)
            ->assertSee('id="tab-pages"', false)
            ->assertSee('demo-badge', false)
            ->assertSee('SIMULATED DATA');
    }
}
