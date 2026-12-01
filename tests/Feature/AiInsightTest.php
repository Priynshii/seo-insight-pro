<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Website;
use App\Services\Insights\AiInsightWriter;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiInsightTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('seo_insight_pro_test', DB::connection()->getDatabaseName());

        config(['services.ollama.url' => 'http://127.0.0.1:11434', 'services.ollama.model' => 'llama3.2:3b']);

        Http::preventStrayRequests();
    }

    private function site(User $owner, string $source = 'demo'): Website
    {
        return $owner->websites()->create(['name' => 'S', 'url' => 'https://s.example/', 'data_source' => $source]);
    }

    private function reply(string $first): array
    {
        return ['message' => ['content' => json_encode(['suggestions' => [$first, 'Add internal links.']])]];
    }

    private function generate(Website $website)
    {
        return $this->post('/analytics/ai', ['website' => $website->id, 'range' => '28']);
    }

    public function test_owner_sees_labelled_ai_suggestions_and_no_numbers_are_sent(): void
    {
        $client = User::factory()->create();
        Http::fake(['127.0.0.1:11434/*' => Http::response($this->reply('Rewrite weak page titles.'))]);

        $this->actingAs($client)->followingRedirects();
        $this->generate($this->site($client))->assertOk()
            ->assertSee('Rewrite weak page titles.')->assertSee('AI-generated')->assertSee('Based on SIMULATED DATA');

        Http::assertSent(fn ($r) => $r['model'] === 'llama3.2:3b' && $r['stream'] === false
            && str_starts_with($r['messages'][1]['content'], 'TOPICS:')
            && ! str_contains($r['messages'][1]['content'], '%'));
    }

    public function test_bad_answer_is_rejected_after_three_attempts(): void
    {
        $client = User::factory()->create();
        Http::fake(['127.0.0.1:11434/*' => Http::response($this->reply('CTR has decreased by 22.9%.'))]);

        $this->actingAs($client);
        $this->generate($this->site($client))->assertSessionHas('ai_error')->assertSessionMissing('ai');

        Http::assertSentCount(3);
    }

    public function test_numbers_claims_and_links_are_rejected(): void
    {
        $check = fn (string $text) => AiInsightWriter::parse($this->reply($text)['message']['content'], ['seo tips 2026']);

        $this->assertNotNull($check('Improve the title of the page for "seo tips 2026".'));
        $this->assertNull($check('Add 5 links.'));
        $this->assertNull($check('Your CTR decreased, so rewrite titles.'));
        $this->assertNull($check('Your average position is better now.'));
        $this->assertNull($check('Read https://example.com first.'));
        $this->assertNull(AiInsightWriter::parse('not json'));
    }

    public function test_other_client_cannot_send_data_to_ai(): void
    {
        $website = $this->site(User::factory()->create());
        Http::fake();

        $this->actingAs(User::factory()->create());
        $this->generate($website)->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_website_without_data_does_not_call_ai(): void
    {
        $client = User::factory()->create();
        Http::fake();

        $this->actingAs($client);
        $this->generate($this->site($client, 'gsc'))->assertSessionHas('ai_error');

        Http::assertNothingSent();
    }

    public function test_remote_address_and_cloud_model_are_refused(): void
    {
        $client = User::factory()->create();
        $website = $this->site($client);
        Http::fake();
        $this->actingAs($client);

        config(['services.ollama.url' => 'http://ai.example.com']);
        $this->generate($website)->assertSessionHas('ai_error');

        config(['services.ollama.url' => 'http://127.0.0.1:11434', 'services.ollama.model' => 'some-model:cloud']);
        $this->generate($website)->assertSessionHas('ai_error');

        Http::assertNothingSent();
    }

    public function test_dashboard_still_works_when_ollama_is_off(): void
    {
        $client = User::factory()->create();
        Http::fake(['127.0.0.1:11434/*' => Http::failedConnection()]);

        $this->actingAs($client)->followingRedirects();
        $this->generate($this->site($client))->assertOk()
            ->assertSee('Check that the Ollama app is running')->assertSee('SEO insights');
    }
}
