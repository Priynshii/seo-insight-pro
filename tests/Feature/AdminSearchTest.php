<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminSearchTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('seo_insight_pro_test', DB::connection()->getDatabaseName());
    }

    public function test_admin_can_search_websites(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN])->save();
        $owner = User::factory()->create(['name' => 'Zed Searchclient']);
        $owner->websites()->create(['name' => 'Alpha Store', 'url' => 'https://alpha.example/', 'data_source' => 'demo']);
        User::factory()->create()->websites()->create(['name' => 'Beta Blog', 'url' => 'https://beta.example/', 'data_source' => 'demo']);

        $this->actingAs($admin);

        foreach (['alpha st', 'alpha.example', 'searchclient'] as $term) {
            $this->get('/admin/dashboard?q='.urlencode($term))->assertOk()
                ->assertSee('Alpha Store')->assertDontSee('Beta Blog');
        }

        $this->get('/admin/dashboard?q='.urlencode('%'))->assertOk()->assertSee('No matching websites found.');
    }
}
