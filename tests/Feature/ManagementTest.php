<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Website;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ManagementTest extends TestCase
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

    private function payload(User $client, array $extra = []): array
    {
        return $extra + [
            'user_id' => $client->id,
            'name' => 'Shop',
            'url' => 'https://shop.example/',
            'data_source' => 'demo',
            'status' => 'active',
        ];
    }

    public function test_admin_pages_load(): void
    {
        $admin = $this->admin();
        $client = User::factory()->create();
        $this->actingAs($admin)->post('/admin/websites', $this->payload($client));
        $website = Website::where('user_id', $client->id)->firstOrFail();

        foreach (['/admin/dashboard', '/admin/clients', '/admin/clients/create', "/admin/clients/{$client->id}/edit",
            '/admin/websites', '/admin/websites/create', "/admin/websites/{$website->id}/edit"] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_client_cannot_use_admin_management(): void
    {
        $client = User::factory()->create();

        $this->actingAs($client)->get('/admin/clients')->assertForbidden();
        $this->actingAs($client)->get('/admin/websites')->assertForbidden();
        $this->actingAs($client)->post('/admin/websites', $this->payload($client))->assertForbidden();
        $this->assertSame(0, $client->websites()->count());
    }

    public function test_admin_adds_a_client_and_role_cannot_be_injected(): void
    {
        $this->actingAs($this->admin())->post('/admin/clients', [
            'name' => 'Acme',
            'email' => 'Owner@Acme.test',
            'password' => 'test-only-pass-123',
            'password_confirmation' => 'test-only-pass-123',
            'role' => 'admin',
        ])->assertRedirect(route('admin.clients.index'));

        $this->assertDatabaseHas('users', ['email' => 'owner@acme.test', 'role' => 'client']);
    }

    public function test_blank_password_keeps_old_one_and_admin_accounts_are_protected(): void
    {
        $admin = $this->admin();
        $client = User::factory()->create();

        $this->actingAs($admin)->put("/admin/clients/{$client->id}", [
            'name' => 'New Name', 'email' => $client->email, 'password' => '', 'password_confirmation' => '',
        ])->assertSessionHasNoErrors();

        $this->assertSame('New Name', $client->fresh()->name);
        $this->assertTrue(Hash::check('password', $client->fresh()->password));
        $this->actingAs($admin)->get("/admin/clients/{$admin->id}/edit")->assertNotFound();
    }

    public function test_website_is_assigned_url_normalized_and_duplicates_rejected(): void
    {
        $admin = $this->admin();
        $client = User::factory()->create();

        $this->actingAs($admin)->post('/admin/websites', $this->payload($client, ['url' => 'HTTPS://Shop.Example']))
            ->assertRedirect(route('admin.websites.index'));
        $this->assertSame('https://shop.example/', $client->websites()->first()->url);

        $this->actingAs($admin)->post('/admin/websites', $this->payload($client))->assertSessionHasErrors('url');
        $this->assertSame(1, $client->websites()->count());
    }

    public function test_website_cannot_be_assigned_to_admin_or_use_bad_values(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/websites', $this->payload($admin, [
            'url' => 'ftp://shop.example', 'data_source' => 'other',
        ]))->assertSessionHasErrors(['user_id', 'url', 'data_source']);
    }

    public function test_owner_and_source_stay_fixed_and_url_locks_after_data(): void
    {
        $admin = $this->admin();
        $client = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($admin)->post('/admin/websites', $this->payload($client));
        $website = $client->websites()->firstOrFail();

        $this->actingAs($admin)->put("/admin/websites/{$website->id}", $this->payload($other, [
            'name' => 'Renamed', 'data_source' => 'gsc',
        ]))->assertSessionHasNoErrors();

        $website->refresh();
        $this->assertSame(['Renamed', 'demo', $client->id], [$website->name, $website->data_source, $website->user_id]);

        $website->dailyMetrics()->create([
            'metric_date' => '2026-11-01', 'clicks' => 1, 'impressions' => 10, 'ctr' => 0.1, 'average_position' => 3,
        ]);

        $this->actingAs($admin)->put("/admin/websites/{$website->id}", $this->payload($client, ['url' => 'https://new.example/']))
            ->assertSessionHasErrors('url');
        $this->assertSame('https://shop.example/', $website->fresh()->url);
    }
}
