<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('seo_insight_pro_test', DB::connection()->getDatabaseName());
        config(['services.registration.enabled' => true]);
    }

    private function payload(array $extra = []): array
    {
        return $extra + ['name' => 'New Person', 'email' => 'New.Person@Test.example', 'password' => 'StrongPass123', 'password_confirmation' => 'StrongPass123'];
    }

    public function test_signup_creates_client_with_sample_website_and_logs_in(): void
    {
        $this->get('/register')->assertOk()->assertSee('Create your account');

        $this->post('/register', $this->payload(['role' => 'admin']))->assertRedirect(route('client.dashboard'));

        $user = User::where('email', 'new.person@test.example')->firstOrFail();
        $this->assertSame('client', $user->role);
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('StrongPass123', $user->password));
        $this->assertSame(['demo'], $user->websites()->pluck('data_source')->all());
    }

    public function test_bad_input_is_rejected(): void
    {
        User::factory()->create(['email' => 'taken@test.example']);

        $this->post('/register', $this->payload(['email' => 'taken@test.example']))->assertSessionHasErrors('email');
        $this->post('/register', $this->payload(['password' => 'short1', 'password_confirmation' => 'short1']))->assertSessionHasErrors('password');
        $this->post('/register', $this->payload(['password' => 'onlyletterspassword', 'password_confirmation' => 'onlyletterspassword']))->assertSessionHasErrors('password');
        $this->post('/register', $this->payload(['password_confirmation' => 'Different123']))->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_bots_and_disabled_signup_are_blocked(): void
    {
        $this->post('/register', $this->payload(['contact_me' => 'spam']))->assertRedirect(route('login'));
        $this->assertDatabaseMissing('users', ['email' => 'new.person@test.example']);

        config(['services.registration.enabled' => false]);
        $this->get('/register')->assertNotFound();
        $this->post('/register', $this->payload())->assertNotFound();
    }

    public function test_account_page_updates_name_and_password(): void
    {
        $user = User::factory()->create(['password' => 'OldPassword123']);

        $this->get('/account')->assertRedirect('/login');
        $this->actingAs($user)->get('/account')->assertOk()->assertSee('Change password');

        $this->put('/account/profile', ['name' => 'Renamed'])->assertRedirect();
        $this->assertSame('Renamed', $user->fresh()->name);

        $this->put('/account/password', ['current_password' => 'wrong', 'password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123'])
            ->assertSessionHasErrors('current_password', null, 'password');
        $this->assertTrue(Hash::check('OldPassword123', $user->fresh()->password));

        $this->put('/account/password', ['current_password' => 'OldPassword123', 'password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('NewPassword123', $user->fresh()->password));
    }
}
