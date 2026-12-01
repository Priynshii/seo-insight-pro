<?php

namespace App\Services\Google;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class SearchConsoleClient
{
    private const BASE = 'https://www.googleapis.com/webmasters/v3/sites/';

    private ?string $token = null;

    private int $tokenExpiresAt = 0;

    public function account(): ServiceAccount
    {
        return ServiceAccount::fromFile((string) config('services.search_console.key_path'));
    }

    /** Property tak asli access check karta hai. Fail hone par exception. */
    public function verifyProperty(string $property): string
    {
        $response = $this->send(fn () => $this->request()->get(self::BASE.rawurlencode($property)));
        $level = (string) $response->json('permissionLevel');

        if (! in_array($level, ['siteOwner', 'siteFullUser', 'siteRestrictedUser'], true)) {
            throw new SearchConsoleException('The service account does not have verified access to this property.');
        }

        // Search Analytics bhi chalna chahiye. Khali result bhi theek hai.
        $today = CarbonImmutable::now('America/Los_Angeles');
        $this->searchAnalytics($property, $today->subDays(28), $today->subDay(), ['date'], 1);

        return $level;
    }

    /**
     * Rows: keys (dimensions ke order mein), clicks, impressions, ctr (0-1), position.
     * Agle page ke liye startRow badhayein.
     */
    public function searchAnalytics(string $property, CarbonImmutable $from, CarbonImmutable $to,
        array $dimensions, int $rowLimit = 25000, int $startRow = 0): array
    {
        $response = $this->send(fn () => $this->request()->post(self::BASE.rawurlencode($property).'/searchAnalytics/query', [
            'startDate' => $from->toDateString(),
            'endDate' => $to->toDateString(),
            'dimensions' => $dimensions,
            'rowLimit' => $rowLimit,
            'startRow' => $startRow,
        ]));

        return array_map(fn (array $row) => [
            'keys' => $row['keys'] ?? [],
            'clicks' => (int) $row['clicks'],
            'impressions' => (int) $row['impressions'],
            'ctr' => (float) $row['ctr'],
            'position' => (float) $row['position'],
        ], $response->json('rows') ?? []);
    }

    private function request(): PendingRequest
    {
        return Http::withToken($this->accessToken())->acceptJson()->timeout(30);
    }

    // Token sirf memory mein rehta hai, database ya log mein nahi
    private function accessToken(): string
    {
        if ($this->token !== null && time() < $this->tokenExpiresAt) {
            return $this->token;
        }

        $assertion = $this->account()->assertion(time());

        $response = $this->send(fn () => Http::asForm()->timeout(30)->post(ServiceAccount::TOKEN_URL, [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $assertion,
        ]), 'Google rejected the service account key. Check that the key is still active and the computer clock is correct.');

        $token = $response->json('access_token');

        if (! is_string($token) || $token === '') {
            throw new SearchConsoleException('Google did not return an access token.');
        }

        $this->tokenExpiresAt = time() + max(0, (int) $response->json('expires_in') - 60);

        return $this->token = $token;
    }

    private function send(callable $call, ?string $failure = null): Response
    {
        try {
            $response = $call();
        } catch (ConnectionException) {
            throw new SearchConsoleException('Could not reach Google. Check the internet connection and try again.');
        }

        if ($response->successful()) {
            return $response;
        }

        throw new SearchConsoleException($failure ?? match ($response->status()) {
            401 => 'Google rejected the login. Check the service account key.',
            403 => 'Access denied. Add the service account email to this property and check that the Search Console API is enabled.',
            404 => 'Property not found for this service account. Check the property value and its user list.',
            429 => 'Google API usage limit reached. Try again later.',
            default => 'Google API request failed with status '.$response->status().'.',
        });
    }
}
