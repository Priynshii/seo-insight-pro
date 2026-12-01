<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Website;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('seo_insight_pro_test', DB::connection()->getDatabaseName());
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => User::ROLE_ADMIN])->save();

        return $user;
    }

    private function website(User $owner, string $name): Website
    {
        return $owner->websites()->create([
            'name' => $name,
            'url' => 'https://'.strtolower($name).'.example/',
            'data_source' => Website::SOURCE_DEMO,
        ]);
    }

    public function test_login_page_loads_and_guests_are_redirected(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in to your account');

        foreach (['/dashboard', '/admin/dashboard', '/client/dashboard'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_user_can_log_in_and_log_out(): void
    {
        // UserFactory ka default password 'password' hai
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected_and_rate_limited(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
                ->assertSessionHasErrors('email');
        }

        // Limit ke baad sahi password bhi thodi der block rahega
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_roles_cannot_open_each_others_dashboard(): void
    {
        $client = User::factory()->create();
        $this->actingAs($client)->get('/dashboard')->assertRedirect(route('client.dashboard'));
        $this->actingAs($client)->get('/admin/dashboard')->assertForbidden();

        $admin = $this->admin();
        $this->actingAs($admin)->get('/dashboard')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
        $this->actingAs($admin)->get('/client/dashboard')->assertForbidden();
    }

    public function test_client_sees_only_own_websites(): void
    {
        $client = User::factory()->create();
        $other = User::factory()->create();
        $own = $this->website($client, 'MySite');
        $foreign = $this->website($other, 'OtherSite');

        $this->actingAs($client)->get('/client/dashboard')
            ->assertOk()
            ->assertSee('MySite')
            ->assertSee('SIMULATED DATA')
            ->assertDontSee('OtherSite');

        $this->assertTrue(Gate::forUser($client)->allows('view', $own));
        $this->assertFalse(Gate::forUser($client)->allows('view', $foreign));
        $this->assertFalse(Gate::forUser($client)->allows('update', $own));
        $this->assertTrue(Gate::forUser($this->admin())->allows('view', $foreign));
    }

    public function test_create_user_command_makes_an_admin(): void
    {
        $this->artisan('app:create-user --admin')
            ->expectsQuestion('Name', 'Boss')
            ->expectsQuestion('Email', 'Boss@Example.test')
            ->expectsQuestion('Password (kam se kam 10 characters)', 'test-only-pass-123')
            ->expectsQuestion('Password dobara', 'test-only-pass-123')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['email' => 'boss@example.test', 'role' => 'admin']);
    }
}
