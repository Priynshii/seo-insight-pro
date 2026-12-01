<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminOverviewTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('seo_insight_pro_test', DB::connection()->getDatabaseName());
    }

    public function test_admin_sees_websites_with_source_labels(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN])->save();
        $site = User::factory()->create()->websites()
            ->create(['name' => 'Overview Shop', 'url' => 'https://o.example/', 'data_source' => 'demo']);

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()
            ->assertSee('Overview Shop')->assertSee('SIMULATED DATA')
            ->assertSee(route('analytics', ['website' => $site->id]));
    }
}
