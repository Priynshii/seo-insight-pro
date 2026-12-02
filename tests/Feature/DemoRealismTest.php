<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Website;
use App\Services\Analytics\DemoDataProvider;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoRealismTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('seo_insight_pro_test', DB::connection()->getDatabaseName());
        $this->travelTo('2026-12-01 12:00:00');
    }

    private function site(string $name, string $url): Website
    {
        return User::factory()->create()->websites()->create(['name' => $name, 'url' => $url, 'data_source' => 'demo']);
    }

    public function test_each_niche_has_its_own_believable_data(): void
    {
        $provider = new DemoDataProvider;
        $from = CarbonImmutable::parse('2026-11-01');
        $to = CarbonImmutable::parse('2026-11-28');
        $top = [];

        foreach ([['Northwind Shoes', 'https://northwind-shoes.example/'], ['Cafe Aroma', 'https://cafe-aroma.example/'],
                  ['Learn Python Hub', 'https://learn-python-hub.example/'], ['CloudDesk Analytics', 'https://clouddesk-analytics.example/']] as [$name, $url]) {
            $site = $this->site($name, $url);
            $days = $provider->daily($site, $from, $to);
            $queries = $provider->topQueries($site, $from, $to, 100);
            $pages = $provider->topPages($site, $from, $to, 100);

            $this->assertCount(28, $days);
            $this->assertGreaterThan(10, $queries->count());
            $this->assertGreaterThan(5, $pages->count());
            $this->assertTrue($days->every(fn ($d) => $d['clicks'] <= $d['impressions'] && $d['position'] >= 1));
            $this->assertTrue($queries->every(fn ($q) => $q['clicks'] <= $q['impressions'] && $q['ctr'] <= 1 && $q['position'] >= 1));
            $this->assertLessThanOrEqual($days->sum('clicks'), $queries->sum('clicks'));
            $this->assertLessThanOrEqual($days->sum('clicks'), $pages->sum('clicks'));
            $this->assertEquals($queries, $provider->topQueries($site, $from, $to, 100));

            $top[$name] = $queries[0]['label'];
        }

        $this->assertCount(4, array_unique($top));
    }

    public function test_command_creates_demo_sites_only_for_a_client_and_saves_no_metrics(): void
    {
        $client = User::factory()->create(['email' => 'demo-client@test.example']);
        $before = DB::table('daily_metrics')->count() + DB::table('query_metrics')->count() + DB::table('page_metrics')->count();

        $this->artisan('app:create-demo-sites', ['email' => 'demo-client@test.example'])->assertSuccessful();
        $this->artisan('app:create-demo-sites', ['email' => 'demo-client@test.example'])->assertSuccessful();

        $this->assertSame(4, $client->websites()->where('data_source', 'demo')->count());
        $this->assertSame($before, DB::table('daily_metrics')->count() + DB::table('query_metrics')->count() + DB::table('page_metrics')->count());

        $this->artisan('app:create-demo-sites', ['email' => 'nobody@test.example'])->assertFailed();
    }
}
