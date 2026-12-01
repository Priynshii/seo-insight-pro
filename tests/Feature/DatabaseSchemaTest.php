<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Website;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    // Har test ka data rollback hota hai; koi table wipe nahi hoti
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('seo_insight_pro_test', DB::connection()->getDatabaseName());
    }

    private function website(string $source = Website::SOURCE_DEMO): Website
    {
        return User::factory()->create()->websites()->create([
            'name' => 'Test Site',
            'url' => 'https://example.com/',
            'data_source' => $source,
        ]);
    }

    private function metric(array $extra = []): array
    {
        return $extra + [
            'metric_date' => '2026-11-01',
            'clicks' => 5,
            'impressions' => 100,
            'ctr' => 0.05,
            'average_position' => 8.4,
        ];
    }

    public function test_new_user_is_a_client_and_role_is_not_mass_assignable(): void
    {
        $user = User::factory()->create();

        $this->assertSame(User::ROLE_CLIENT, $user->fresh()->role);
        $this->assertFalse((new User)->isFillable('role'));
    }

    public function test_relationships_and_casts_work(): void
    {
        $website = $this->website();
        $website->googleConnection()->create(['property_uri' => 'sc-domain:example.com', 'auth_type' => 'oauth']);
        $website->dailyMetrics()->create($this->metric());
        $website->queryMetrics()->create($this->metric(['query' => 'seo tools']));
        $website->pageMetrics()->create($this->metric(['page_url' => 'https://example.com/a']));
        $website->syncLogs()->create(['status' => 'success', 'meta' => ['rows' => 1]]);

        $this->assertSame('pending', $website->googleConnection->connection_status);
        $this->assertSame(5, $website->dailyMetrics()->first()->clicks);
        $this->assertSame('seo tools', $website->queryMetrics()->first()->query);
        $this->assertSame(['rows' => 1], $website->syncLogs()->first()->meta);
        $this->assertTrue($website->dailyMetrics()->first()->website->is($website));
    }

    public function test_upsert_updates_instead_of_duplicating(): void
    {
        $website = $this->website();
        $row = $this->metric(['website_id' => $website->id, 'query' => str_repeat('long query ', 500)]);
        $keys = ['website_id', 'metric_date', 'query_hash'];

        DB::table('query_metrics')->upsert([$row], $keys, ['clicks']);
        DB::table('query_metrics')->upsert([['clicks' => 9] + $row], $keys, ['clicks']);

        $this->assertSame(1, $website->queryMetrics()->count());
        $this->assertSame(9, $website->queryMetrics()->first()->clicks);
    }

    public function test_duplicate_daily_row_is_rejected(): void
    {
        $website = $this->website();
        $website->dailyMetrics()->create($this->metric());

        $this->expectException(QueryException::class);
        $website->dailyMetrics()->create($this->metric());
    }

    public function test_invalid_ctr_is_rejected(): void
    {
        $website = $this->website();

        $this->expectException(QueryException::class);
        $website->dailyMetrics()->create($this->metric(['ctr' => 5]));
    }

    public function test_data_source_cannot_change(): void
    {
        $website = $this->website(Website::SOURCE_DEMO);

        $this->expectException(LogicException::class);
        $website->update(['data_source' => Website::SOURCE_GSC]);
    }

    public function test_client_with_websites_cannot_be_deleted(): void
    {
        $website = $this->website();

        $this->expectException(QueryException::class);
        $website->user->delete();
    }
}
