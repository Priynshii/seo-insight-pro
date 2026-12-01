<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LandingTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('seo_insight_pro_test', DB::connection()->getDatabaseName());
    }

    public function test_visitor_sees_landing_page_and_logged_in_user_is_redirected(): void
    {
        $this->get('/')->assertOk()->assertSee('Turn search data into clear SEO actions')
            ->assertSee('Illustrative layout, not real data')->assertSee(route('login'));

        $this->actingAs(User::factory()->create())->get('/')->assertRedirect(route('dashboard'));
    }

    public function test_login_page_uses_new_design(): void
    {
        $this->get('/login')->assertOk()->assertSee('Welcome back')->assertSee('Sign in to your account');
    }

    public function test_admin_pages_render_with_sidebar_and_filters(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN])->save();
        $this->actingAs($admin);

        $this->get('/admin/clients')->assertOk()->assertSee('data-row-filter="clients-table"', false)->assertSee('side-link', false);
        $this->get('/admin/websites')->assertOk()->assertSee('data-row-filter="websites-table"', false);
        $this->get('/admin/dashboard')->assertOk()->assertSee('Websites');
    }

    public function test_client_does_not_see_admin_links(): void
    {
        $this->actingAs(User::factory()->create())->get('/client/dashboard')->assertOk()
            ->assertSee('My websites')
            ->assertDontSee(route('admin.clients.index'), false);
    }
}
