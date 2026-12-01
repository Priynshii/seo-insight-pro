<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Website;
use App\Services\Google\PropertyUri;
use App\Services\Google\SearchConsoleClient;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleConnectionTest extends TestCase
{
    use DatabaseTransactions;

    private string $keyPath;

    private string $publicKey;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('seo_insight_pro_test', DB::connection()->getDatabaseName());

        // Test ke liye turant bani nakli key
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $private);
        $this->publicKey = openssl_pkey_get_details($key)['key'];
        $this->keyPath = tempnam(sys_get_temp_dir(), 'sa');
        file_put_contents($this->keyPath, json_encode([
            'type' => 'service_account', 'client_email' => 'bot@test-project.iam.gserviceaccount.com', 'private_key' => $private,
        ]));
        config(['services.search_console.key_path' => $this->keyPath]);

        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        @unlink($this->keyPath);
        parent::tearDown();
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => User::ROLE_ADMIN])->save();

        return $user;
    }

    private function website(string $source = 'gsc'): Website
    {
        return User::factory()->create()->websites()->create([
            'name' => 'Real', 'url' => 'https://real.example/', 'data_source' => $source,
        ]);
    }

    private function connected(Website $website): void
    {
        $website->googleConnection()->create(['property_uri' => 'https://real.example/', 'auth_type' => 'service_account']);
    }

    private function fakeGoogle(int $status = 200, string $level = 'siteRestrictedUser'): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'fake-token', 'expires_in' => 3600]),
            '*/searchAnalytics/query' => Http::response(['rows' => [
                ['keys' => ['2026-11-01'], 'clicks' => 3, 'impressions' => 40, 'ctr' => 0.075, 'position' => 6.5],
            ]]),
            'www.googleapis.com/webmasters/v3/sites/*' => Http::response(['permissionLevel' => $level], $status),
        ]);
    }

    public function test_only_admin_can_open_and_demo_sites_cannot_connect(): void
    {
        $website = $this->website();

        $this->actingAs($website->user)->get("/admin/websites/{$website->id}/google")->assertForbidden();
        $this->actingAs($website->user)->post("/admin/websites/{$website->id}/google/test")->assertForbidden();
        $this->actingAs($this->admin())->get("/admin/websites/{$website->id}/google")
            ->assertOk()->assertSee('bot@test-project.iam.gserviceaccount.com')->assertSee('Not configured')
            ->assertDontSee('PRIVATE KEY');
        $this->actingAs($this->admin())->get('/admin/websites/'.$this->website('demo')->id.'/google')->assertNotFound();
        $this->actingAs($this->admin())->get('/admin/websites')->assertOk();
    }

    public function test_property_must_match_website_and_saving_does_not_connect(): void
    {
        $website = $this->website();
        $url = "/admin/websites/{$website->id}/google";

        $this->actingAs($this->admin())->post($url, ['property_uri' => 'sc-domain:other.example'])
            ->assertSessionHasErrors('property_uri');
        $this->assertNull($website->googleConnection()->first());

        $this->actingAs($this->admin())->post($url, ['property_uri' => 'HTTPS://Real.Example'])->assertSessionHasNoErrors();

        $this->assertSame('pending', $website->googleConnection()->first()->connection_status);
        Http::assertNothingSent();

        $this->assertTrue(PropertyUri::matches('sc-domain:real.example', 'https://www.real.example/'));
        $this->assertFalse(PropertyUri::matches('sc-domain:real.example', 'https://evilreal.example/'));
        $this->assertFalse(PropertyUri::matches('https://real.example/', 'https://real.example/other/'));
    }

    public function test_successful_test_marks_connected_with_signed_read_only_request(): void
    {
        $this->fakeGoogle();
        $website = $this->website();
        $this->connected($website);

        $this->actingAs($this->admin())->post("/admin/websites/{$website->id}/google/test")->assertSessionHas('success');

        $connection = $website->googleConnection()->first();
        $this->assertSame('connected', $connection->connection_status);
        $this->assertNotNull($connection->last_verified_at);

        Http::assertSent(function (Request $request) {
            if ($request->url() !== 'https://oauth2.googleapis.com/token') {
                return false;
            }

            [$header, $claims, $signature] = explode('.', $request['assertion']);
            $decode = fn (string $v) => base64_decode(strtr($v, '-_', '+/'));

            return $request['grant_type'] === 'urn:ietf:params:oauth:grant-type:jwt-bearer'
                && json_decode($decode($claims), true)['scope'] === 'https://www.googleapis.com/auth/webmasters.readonly'
                && openssl_verify("$header.$claims", $decode($signature), $this->publicKey, OPENSSL_ALGO_SHA256) === 1;
        });
        Http::assertSent(fn (Request $request) => str_contains($request->url(), rawurlencode('https://real.example/'))
            && $request->hasHeader('Authorization', 'Bearer fake-token'));
    }

    public function test_denied_access_is_not_marked_connected(): void
    {
        $this->fakeGoogle(403);
        $website = $this->website();
        $this->connected($website);

        $this->actingAs($this->admin())->post("/admin/websites/{$website->id}/google/test")->assertSessionHas('error');

        $this->assertSame('failed', $website->googleConnection()->first()->connection_status);
    }

    public function test_unverified_user_is_not_marked_connected(): void
    {
        $this->fakeGoogle(200, 'siteUnverifiedUser');
        $website = $this->website();
        $this->connected($website);

        $this->actingAs($this->admin())->post("/admin/websites/{$website->id}/google/test")->assertSessionHas('error');

        $this->assertSame('failed', $website->googleConnection()->first()->connection_status);
    }

    public function test_missing_key_fails_without_calling_google(): void
    {
        config(['services.search_console.key_path' => '/nonexistent/key.json']);
        $website = $this->website();
        $this->connected($website);

        $this->actingAs($this->admin())->post("/admin/websites/{$website->id}/google/test")->assertSessionHas('error');

        $this->assertSame('failed', $website->googleConnection()->first()->connection_status);
        Http::assertNothingSent();
    }

    public function test_search_analytics_request_and_rows(): void
    {
        $this->fakeGoogle();

        $rows = app(SearchConsoleClient::class)->searchAnalytics(
            'sc-domain:real.example', CarbonImmutable::parse('2026-11-01'), CarbonImmutable::parse('2026-11-07'), ['date'], 500, 1000);

        $this->assertSame([['keys' => ['2026-11-01'], 'clicks' => 3, 'impressions' => 40, 'ctr' => 0.075, 'position' => 6.5]], $rows);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'searchAnalytics')
            && $request['startRow'] === 1000 && $request['rowLimit'] === 500 && $request['startDate'] === '2026-11-01');
    }
}
