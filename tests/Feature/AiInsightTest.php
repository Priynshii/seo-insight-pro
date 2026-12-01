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

    private function reply(string $summary): array
    {
        return ['message' => ['content' => json_encode([
            'summary' => $summary,
            'suggestions' => ['Improve page titles.', 'Add internal links.'],
        ])]];
    }

    private function generate(Website $website)
    {
        return $this->post('/analytics/ai', ['website' => $website->id, 'range' => '28']);
    }

    public function test_owner_sees_labelled_ai_answer(): void
    {
        $client = User::factory()->create();
        Http::fake(['127.0.0.1:11434/*' => Http::response($this->reply('Traffic needs a closer look.'))]);

        $this->actingAs($client)->followingRedirects();
        $this->generate($this->site($client))->assertOk()
            ->assertSee('Traffic needs a closer look.')->assertSee('AI-generated')->assertSee('Based on SIMULATED DATA');

        Http::assertSent(fn ($r) => $r['model'] === 'llama3.2:3b' && $r['stream'] === false
            && str_contains($r['messages'][1]['content'], 'FACTS'));
    }

    public function test_invented_number_is_rejected_after_two_attempts(): void
    {
        $client = User::factory()->create();
        Http::fake(['127.0.0.1:11434/*' => Http::response($this->reply('Clicks reached 987654321.'))]);

        $this->actingAs($client);
        $this->generate($this->site($client))->assertSessionHas('ai_error')->assertSessionMissing('ai');

        Http::assertSentCount(2);
    }

    public function test_number_check_accepts_only_numbers_from_facts(): void
    {
        $facts = '- 1,200 clicks. Overall CTR: 2.50%.';
        $answer = fn (string $summary) => AiInsightWriter::parse($this->reply($summary)['message']['content'], $facts);

        $this->assertNotNull($answer('There were 1200 clicks with CTR 2.5%.'));
        $this->assertNull($answer('There were 1,300 clicks.'));
        $this->assertNull($answer('See https://example.com for help.'));
        $this->assertNull(AiInsightWriter::parse('not json', $facts));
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
