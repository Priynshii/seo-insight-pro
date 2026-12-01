<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Website;
use App\Services\Analytics\Csv;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('seo_insight_pro_test', DB::connection()->getDatabaseName());
        $this->travelTo('2026-12-01 12:00:00');
    }

    private function website(string $source): Website
    {
        return User::factory()->create()->websites()->create([
            'name' => 'My Shop', 'url' => 'https://shop.example/', 'data_source' => $source,
        ]);
    }

    private function url(Website $website, string $type): string
    {
        return "/analytics/export?type=$type&website={$website->id}&range=custom&from=2026-11-01&to=2026-11-07";
    }

    public function test_demo_export_is_labelled_simulated(): void
    {
        $website = $this->website('demo');

        $response = $this->actingAs($website->user)->get($this->url($website, 'daily'))->assertOk()
            ->assertDownload('my-shop_daily_2026-11-01_2026-11-07_SIMULATED.csv');
        $lines = explode("\n", trim($response->streamedContent()));

        $this->assertCount(8, $lines); // header + 7 din
        $this->assertStringContainsString('SIMULATED DATA', $lines[1]);
    }

    public function test_real_export_has_only_stored_rows_and_blocks_formulas(): void
    {
        $website = $this->website('gsc');
        $website->queryMetrics()->create(['query' => '=1+1', 'metric_date' => '2026-11-02',
            'clicks' => 2, 'impressions' => 40, 'ctr' => 0.05, 'average_position' => 3]);

        $csv = $this->actingAs($website->user)->get($this->url($website, 'queries'))->assertOk()->streamedContent();

        $this->assertStringContainsString("'=1+1", $csv);
        $this->assertStringContainsString('Google Search Console', $csv);
        $this->assertStringNotContainsString('SIMULATED', $csv);
        $this->assertCount(2, explode("\n", trim($csv)));

        // Data nahi to sirf header, nakli rows nahi
        $empty = $this->actingAs($website->user)->get($this->url($website, 'pages'))->streamedContent();
        $this->assertCount(1, explode("\n", trim($empty)));
    }

    public function test_access_and_type_are_checked_and_dashboard_has_links(): void
    {
        $website = $this->website('demo');

        $this->get($this->url($website, 'daily'))->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get($this->url($website, 'daily'))->assertForbidden();
        $this->actingAs($website->user)->get($this->url($website, 'users'))->assertSessionHasErrors('type');
        $this->actingAs($website->user)->get('/analytics')->assertOk()->assertSee('Export CSV');
    }

    public function test_csv_cell_protection_keeps_numbers(): void
    {
        foreach (['=a', '+a', '-a', '@a'] as $value) {
            $this->assertSame("'".$value, Csv::safe($value));
        }

        $this->assertSame(-5, Csv::safe(-5));
        $this->assertSame('seo tips', Csv::safe('seo tips'));
    }
}
