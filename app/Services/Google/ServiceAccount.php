<?php

namespace App\Services\Google;

class ServiceAccount
{
    public const SCOPE = 'https://www.googleapis.com/auth/webmasters.readonly';

    // Fixed URL: key file ke andar likhe URL par bharosa nahi karte
    public const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private function __construct(public readonly string $email, private readonly string $privateKey)
    {
    }

    public static function fromFile(string $path): self
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new SearchConsoleException('Service account key file was not found on the server.');
        }

        $data = json_decode((string) file_get_contents($path), true);

        if (! is_array($data) || ($data['type'] ?? null) !== 'service_account'
            || empty($data['client_email']) || empty($data['private_key'])) {
            throw new SearchConsoleException('The key file is not a valid service account JSON key.');
        }

        return new self($data['client_email'], $data['private_key']);
    }

    /** Google ko bhejne ke liye signed JWT */
    public function assertion(int $now): string
    {
        $encode = fn (string $value) => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');

        $unsigned = $encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$encode(json_encode([
            'iss' => $this->email,
            'scope' => self::SCOPE,
            'aud' => self::TOKEN_URL,
            'iat' => $now,
            'exp' => $now + 3600,
        ]));

        $key = openssl_pkey_get_private($this->privateKey);

        if ($key === false || ! openssl_sign($unsigned, $signature, $key, OPENSSL_ALGO_SHA256)) {
            throw new SearchConsoleException('The private key in the key file could not be used.');
        }

        return $unsigned.'.'.$encode($signature);
    }
}
