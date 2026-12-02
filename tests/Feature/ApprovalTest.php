<?php

namespace Tests\Feature;

use App\Models\GoogleConnection;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ApprovalTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('seo_insight_pro_test', DB::connection()->getDatabaseName());
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN])->save();

        return $admin;
    }

    private function pending(string $status = User::STATUS_PENDING): User
    {
        $user = User::factory()->create(['password' => 'GoodPassword123']);
        $user->forceFill(['status' => $status])->save();

        return $user;
    }

    public function test_pending_user_cannot_log_in_until_approved(): void
    {
        $user = $this->pending();

        $this->post('/login', ['email' => $user->email, 'password' => 'GoodPassword123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $rejected = $this->pending(User::STATUS_REJECTED);
        $this->post('/login', ['email' => $rejected->email, 'password' => 'GoodPassword123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $user->forceFill(['status' => User::STATUS_ACTIVE])->save();
        $this->post('/login', ['email' => $user->email, 'password' => 'GoodPassword123'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_approves_and_user_gets_sample_website(): void
    {
        $user = $this->pending();

        $this->actingAs($this->admin())->get('/admin/dashboard')->assertOk()
            ->assertSee('Pending sign-ups')->assertSee($user->email);

        $this->post(route('admin.clients.approve', $user))->assertRedirect();

        $this->assertSame(User::STATUS_ACTIVE, $user->fresh()->status);
        $this->assertSame(['demo'], $user->websites()->pluck('data_source')->all());

        // Dobara approve karne se doosri sample website nahi banti
        $this->post(route('admin.clients.approve', $user))->assertRedirect();
        $this->assertSame(1, $user->websites()->count());
    }

    public function test_admin_rejects_pending_signup(): void
    {
        $user = $this->pending();

        $this->actingAs($this->admin())->post(route('admin.clients.reject', $user))->assertRedirect();
        $this->assertSame(User::STATUS_REJECTED, $user->fresh()->status);
        $this->assertSame(0, $user->websites()->count());
    }

    public function test_clients_cannot_approve_anyone(): void
    {
        $client = User::factory()->create();
        $user = $this->pending();

        $this->actingAs($client)->post(route('admin.clients.approve', $user))->assertForbidden();
        $this->assertSame(User::STATUS_PENDING, $user->fresh()->status);
    }

    public function test_admin_accounts_cannot_be_approved_or_rejected_here(): void
    {
        $admin = $this->admin();
        $other = $this->admin();

        $this->actingAs($admin)->post(route('admin.clients.reject', $other))->assertNotFound();
        $this->assertSame(User::STATUS_ACTIVE, $other->fresh()->status);
    }

    public function test_logged_in_user_is_logged_out_when_account_is_deactivated(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/client/dashboard')->assertOk();

        $user->forceFill(['status' => User::STATUS_REJECTED])->save();

        $this->actingAs($user->fresh())->get('/client/dashboard')->assertRedirect(route('login'));
    }

    public function test_client_sees_honest_connection_status(): void
    {
        $client = User::factory()->create();
        $site = $client->websites()->create(['name' => 'Real Site', 'url' => 'https://real.example/', 'data_source' => 'gsc']);

        $this->actingAs($client)->get('/client/dashboard')->assertOk()
            ->assertSee('Not connected yet')->assertSee('No performance data yet');

        $site->googleConnection()->create(['property_uri' => 'https://real.example/', 'auth_type' => 'service_account', 'connection_status' => 'connected', 'last_verified_at' => now()]);

        $this->get('/client/dashboard')->assertOk()
            ->assertSee('Connected to Google Search Console')->assertSee('No performance data yet');

        $demo = $client->websites()->create(['name' => 'Demo Shop', 'url' => 'https://demo.example/', 'data_source' => 'demo']);
        $this->get('/client/dashboard')->assertSee('SIMULATED DATA');
    }
}
