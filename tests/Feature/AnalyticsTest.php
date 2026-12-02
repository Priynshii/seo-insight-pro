<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Website;
use App\Services\Analytics\DemoDataProvider;
use App\Services\Analytics\StoredDataProvider;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('seo_insight_pro_test', DB::connection()->getDatabaseName());
        $this->travelTo('2026-12-01 12:00:00');
    }

    private function website(string $source, ?User $owner = null): Website
    {
        return ($owner ?? User::factory()->create())->websites()->create([
            'name' => 'Site '.$source, 'url' => "https://$source.example/", 'data_source' => $source,
        ]);
    }

    public function test_demo_data_is_repeatable_and_consistent(): void
    {
        $website = $this->website('demo');
        $provider = new DemoDataProvider;
        $from = CarbonImmutable::parse('2026-11-01');
        $to = CarbonImmutable::parse('2026-11-30');

        $days = $provider->daily($website, $from, $to);

        $this->assertCount(30, $days);
        $this->assertEquals($days, $provider->daily($website, $from, $to));
        $this->assertTrue($days->every(fn ($d) => $d['clicks'] <= $d['impressions']));
        $this->assertLessThanOrEqual($days->sum('clicks'), $provider->topQueries($website, $from, $to, 100)->sum('clicks'));
        $this->assertCount(0, $provider->daily($website, $to->addDay(), $to->addDays(5)));
    }

    public function test_providers_never_mix_real_and_demo(): void
    {
        $day = CarbonImmutable::parse('2026-11-01');

        try {
            (new DemoDataProvider)->topQueries($this->website('gsc'), $day, $day);
            $this->fail('Demo data was allowed for a real website.');
        } catch (LogicException) {
        }

        $this->expectException(LogicException::class);
        (new StoredDataProvider)->daily($this->website('demo'), $day, $day);
    }

    public function test_demo_dashboard_is_labelled_and_saves_nothing(): void
    {
        $client = User::factory()->create();
        $this->website('demo', $client);
        $before = DB::table('daily_metrics')->count() + DB::table('query_metrics')->count() + DB::table('page_metrics')->count();

        $this->actingAs($client)->get('/analytics')->assertOk()
            ->assertSee('SIMULATED DATA')->assertViewHas('queries', fn ($q) => $q->count() > 5);

        $after = DB::table('daily_metrics')->count() + DB::table('query_metrics')->count() + DB::table('page_metrics')->count();
        $this->assertSame($before, $after);
    }

    public function test_real_website_without_data_shows_empty_state(): void
    {
        $client = User::factory()->create();
        $this->website('gsc', $client);

        $this->actingAs($client)->get('/analytics')->assertOk()
            ->assertSee('Google Search Console source')
            ->assertSee('No data. Nothing from Google Search Console')
            ->assertDontSee('SIMULATED DATA')
            ->assertDontSee('seo analytics tool')
            ->assertViewHas('current', fn ($c) => $c['clicks'] === null && $c['days'] === 0);
    }

    public function test_totals_weighted_position_comparison_and_top_queries(): void
    {
        $client = User::factory()->create();
        $website = $this->website('gsc', $client);

        foreach ([['2026-11-01', 5, 100, 0.05, 4], ['2026-11-08', 10, 100, 0.1, 2], ['2026-11-09', 0, 300, 0, 10]] as [$date, $clicks, $impressions, $ctr, $position]) {
            $row = ['metric_date' => $date, 'clicks' => $clicks, 'impressions' => $impressions, 'ctr' => $ctr, 'average_position' => $position];
            $website->dailyMetrics()->create($row);
            $website->queryMetrics()->create($row + ['query' => 'real query']);
            $website->pageMetrics()->create($row + ['page_url' => 'https://gsc.example/real']);
        }

        $this->actingAs($client)->get('/analytics?range=custom&from=2026-11-08&to=2026-11-14')->assertOk()
            ->assertSee('real query')
            ->assertSee('https://gsc.example/real')
            ->assertViewHas('current', fn ($c) => $c['clicks'] === 10 && $c['impressions'] === 400
                && abs($c['ctr'] - 0.025) < 0.000001 && abs($c['position'] - 8) < 0.000001)
            ->assertViewHas('changes', fn ($c) => abs($c['clicks'] - 100) < 0.000001)
            ->assertViewHas('queries', fn ($q) => $q->count() === 1 && $q[0]['clicks'] === 10 && abs($q[0]['position'] - 8) < 0.000001)
            ->assertViewHas('chart', fn ($c) => count($c['labels']) === 7 && $c['clicks'][2] === null);
    }

    public function test_access_is_limited_and_bad_dates_rejected(): void
    {
        $client = User::factory()->create();
        $own = $this->website('demo', $client);
        $foreign = $this->website('demo');

        $this->get('/analytics')->assertRedirect('/login');
        $this->actingAs($client)->get("/analytics?website={$foreign->id}")->assertForbidden();
        $this->actingAs($client)->get("/analytics?website={$own->id}&range=custom&from=2026-11-10&to=2026-11-01")
            ->assertSessionHasErrors('to');
        $this->actingAs($client)->get('/analytics?range=custom&from=2020-01-01&to=2026-11-01')
            ->assertSessionHasErrors('from');
    }
}
