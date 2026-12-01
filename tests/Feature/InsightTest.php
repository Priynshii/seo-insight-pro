<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Analytics\Summary;
use App\Services\Insights\InsightEngine;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InsightTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('seo_insight_pro_test', DB::connection()->getDatabaseName());
    }

    private function totals(int $clicks, int $days = 7): array
    {
        return ['clicks' => $clicks, 'impressions' => 1000, 'ctr' => $clicks / 1000, 'position' => 9.0, 'days' => $days];
    }

    private function build(array $current, array $previous, array $queries = []): array
    {
        return (new InsightEngine)->build(false, $current, $previous, Summary::changes($current, $previous), $queries);
    }

    public function test_no_data_gives_no_suggestions(): void
    {
        $empty = Summary::totals(collect());
        $result = $this->build($empty, $empty);

        $this->assertSame([], $result['suggestions']);
        $this->assertStringContainsString('Not enough data', $result['summary'][0]);
    }

    public function test_drop_and_low_ctr_query_are_detected(): void
    {
        $result = $this->build($this->totals(50), $this->totals(100), [
            ['label' => 'weak query', 'clicks' => 2, 'impressions' => 400, 'ctr' => 0.005, 'position' => 6.0],
            ['label' => 'tiny query', 'clicks' => 0, 'impressions' => 5, 'ctr' => 0.0, 'position' => 6.0],
        ]);
        $text = json_encode($result);

        $this->assertStringContainsString('Clicks fell by 50.0%', $text);
        $this->assertStringContainsString('weak query', $text);
        $this->assertStringNotContainsString('tiny query', $text);
        $this->assertStringContainsString('Investigate the drop', $text);
    }

    public function test_unequal_coverage_makes_no_change_claim(): void
    {
        $text = json_encode($this->build($this->totals(50), $this->totals(100, 3)));

        $this->assertStringContainsString('not assessed', $text);
        $this->assertStringNotContainsString('fell by', $text);
        $this->assertStringNotContainsString('Investigate the drop', $text);
    }

    public function test_dashboard_labels_insights_by_data_source(): void
    {
        $client = User::factory()->create();
        $demo = $client->websites()->create(['name' => 'D', 'url' => 'https://d.example/', 'data_source' => 'demo']);
        $real = $client->websites()->create(['name' => 'R', 'url' => 'https://r.example/', 'data_source' => 'gsc']);

        $this->actingAs($client)->get("/analytics?website={$demo->id}")->assertOk()
            ->assertSee('SEO insights')->assertSee('Based on SIMULATED DATA');
        $this->actingAs($client)->get("/analytics?website={$real->id}")->assertOk()
            ->assertSee('Not enough data')->assertDontSee('SIMULATED');
    }
}
