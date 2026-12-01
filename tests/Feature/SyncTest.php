<?php

namespace Tests\Feature;

use App\Jobs\SyncWebsite;
use App\Models\User;
use App\Models\Website;
use App\Services\Google\SearchConsoleException;
use App\Services\Sync\SyncDispatcher;
use App\Services\Sync\WebsiteImporter;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SyncTest extends TestCase
{
    use DatabaseTransactions;

    private string $keyPath;

    /** @var array<string, array> dimension => rows */
    private array $google = [];

    private int $status = 200;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('seo_insight_pro_test', DB::connection()->getDatabaseName());

        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $private);
        $this->keyPath = tempnam(sys_get_temp_dir(), 'sa');
        file_put_contents($this->keyPath, json_encode([
            'type' => 'service_account', 'client_email' => 'bot@test.example', 'private_key' => $private,
        ]));
        config([
            'services.search_console.key_path' => $this->keyPath,
            'services.search_console.page_size' => 2,
            'services.search_console.query_limit' => 2,
        ]);

        Http::preventStrayRequests();
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'oauth2.googleapis.com')) {
                return Http::response(['access_token' => 'fake', 'expires_in' => 3600]);
            }

            $rows = $this->google[$request['dimensions'][1] ?? 'date'] ?? [];

            return Http::response(['rows' => array_slice($rows, $request['startRow'], $request['rowLimit'])], $this->status);
        });
    }

    protected function tearDown(): void
    {
        @unlink($this->keyPath);
        parent::tearDown();
    }

    private function website(string $source = 'gsc', string $connection = 'connected'): Website
    {
        $website = User::factory()->create()->websites()->create([
            'name' => 'Real', 'url' => 'https://real.example/', 'data_source' => $source,
        ]);
        $website->googleConnection()->create([
            'property_uri' => 'https://real.example/', 'auth_type' => 'service_account', 'connection_status' => $connection,
        ]);

        return $website;
    }

    private function row(array $keys, int $clicks): array
    {
        return ['keys' => $keys, 'clicks' => $clicks, 'impressions' => 100, 'ctr' => $clicks / 100, 'position' => 5.5];
    }

    private function runJob(Website $website): SyncWebsite
    {
        $log = $website->syncLogs()->create(['status' => 'pending', 'started_at' => now()]);
        $job = new SyncWebsite($log->id, '2026-11-01', '2026-11-07');
        app()->call([$job, 'handle']);

        return $job;
    }

    public function test_import_paginates_limits_queries_and_does_not_duplicate(): void
    {
        $website = $this->website();
        $this->google = [
            'date' => [$this->row(['2026-11-01'], 10), $this->row(['2026-11-03'], 4)],
            'query' => [$this->row(['2026-11-01', 'low'], 1), $this->row(['2026-11-01', 'mid'], 5), $this->row(['2026-11-01', 'top'], 9)],
            'page' => [$this->row(['2026-11-01', 'https://real.example/a'], 7)],
        ];

        $this->runJob($website);

        // 'top' doosre API page par tha; limit 2 ke andar aana chahiye
        $this->assertEqualsCanonicalizing(['top', 'mid'], $website->queryMetrics()->pluck('query')->all());
        $this->assertSame(2, $website->dailyMetrics()->count()); // 02 Nov nakli nahi bana
        $this->assertSame(1, $website->pageMetrics()->count());
        $this->assertSame('success', $website->syncLogs()->first()->status);
        Http::assertSent(fn (Request $r) => ($r['startRow'] ?? null) === 2);

        // Dobara sync: values update, duplicate nahi, purani query top list se bahar
        $this->google['date'][0] = $this->row(['2026-11-01'], 12);
        $this->google['query'] = [$this->row(['2026-11-01', 'top'], 11), $this->row(['2026-11-01', 'new'], 8)];
        $this->runJob($website);

        $this->assertSame(2, $website->dailyMetrics()->count());
        $this->assertSame(12, $website->dailyMetrics()->where('metric_date', '2026-11-01')->first()->clicks);
        $this->assertEqualsCanonicalizing(['top', 'new'], $website->queryMetrics()->pluck('query')->all());
    }

    public function test_empty_response_saves_nothing_and_keeps_old_data(): void
    {
        $website = $this->website();
        $website->queryMetrics()->create(['query' => 'old', 'metric_date' => '2026-11-01',
            'clicks' => 1, 'impressions' => 10, 'ctr' => 0.1, 'average_position' => 2]);

        $this->runJob($website);

        $this->assertSame(0, $website->dailyMetrics()->count());
        $this->assertSame(1, $website->queryMetrics()->count());
        $this->assertSame('Google returned no data for this period.', $website->syncLogs()->first()->message);
    }

    public function test_errors_are_logged_and_final_failure_is_marked(): void
    {
        $website = $this->website();
        $this->status = 429;
        $log = $website->syncLogs()->create(['status' => 'pending', 'started_at' => now()]);
        $job = new SyncWebsite($log->id, '2026-11-01', '2026-11-07');

        try {
            app()->call([$job, 'handle']);
            $this->fail('Expected an exception so the queue can retry.');
        } catch (SearchConsoleException $e) {
            $this->assertSame('pending', $log->fresh()->status);
            $this->assertSame(1, $log->fresh()->attempts);
            $job->failed($e);
        }

        $this->assertSame('failed', $log->fresh()->status);
        $this->assertStringContainsString('usage limit', $log->fresh()->message);
        $this->assertSame(3, $job->tries);
    }

    public function test_only_connected_real_websites_are_queued_once(): void
    {
        Queue::fake();
        Website::query()->update(['status' => 'inactive']);
        $ready = $this->website();
        $demo = $this->website('demo');
        $untested = $this->website('gsc', 'pending');
        $dispatcher = new SyncDispatcher;

        $this->assertTrue($dispatcher->dispatch($ready, 7));
        $this->assertFalse($dispatcher->dispatch($ready, 7));
        $this->assertFalse($dispatcher->dispatch($demo, 7));
        $this->assertFalse($dispatcher->dispatch($untested, 7));
        $this->assertFalse(WebsiteImporter::canSync($demo));
        Queue::assertPushed(SyncWebsite::class, 1);

        $this->travel(2)->hours();
        $this->artisan('app:sync-websites')->expectsOutput('Queued: 1')->assertSuccessful();
        Queue::assertPushed(SyncWebsite::class, 2);
    }

    public function test_only_admin_can_start_sync_and_page_shows_logs(): void
    {
        Queue::fake();
        $website = $this->website();
        $url = "/admin/websites/{$website->id}/google/sync";
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($website->user)->post($url, ['days' => 7])->assertForbidden();
        $this->actingAs($admin)->post($url, ['days' => 9999])->assertSessionHasErrors('days');
        $this->actingAs($admin)->post($url, ['days' => 90])->assertSessionHas('success');
        $this->actingAs($admin)->get("/admin/websites/{$website->id}/google")->assertOk()->assertSee('Sync now')->assertSee('Pending');
        Queue::assertPushed(SyncWebsite::class, 1);
    }
}
