<?php

namespace App\Services\Google;

class PropertyUri
{
    public static function normalize(string $value): string
    {
        $value = trim($value);

        if (str_starts_with(strtolower($value), 'sc-domain:')) {
            return strtolower($value);
        }

        $parts = parse_url($value);

        if (! isset($parts['scheme'], $parts['host'])) {
            return $value;
        }

        return strtolower($parts['scheme']).'://'.strtolower($parts['host'])
            .(isset($parts['port']) ? ':'.$parts['port'] : '')
            .rtrim($parts['path'] ?? '', '/').'/';
    }

    /**
     * Property usi website ki honi chahiye, taaki ek client ka data galti se doosre ko na dikhe.
     * URL-prefix: website URL ke bilkul barabar. Domain: wahi domain ya uska www.
     */
    public static function matches(string $property, string $websiteUrl): bool
    {
        if (str_starts_with($property, 'sc-domain:')) {
            $domain = substr($property, 10);
            $host = strtolower((string) parse_url($websiteUrl, PHP_URL_HOST));

            return str_contains($domain, '.') && ($host === $domain || $host === 'www.'.$domain);
        }

        return preg_match('~^https?://~', $property) === 1 && $property === self::normalize($websiteUrl);
    }
}
