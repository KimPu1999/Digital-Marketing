<?php
namespace App\Services\Seo;

use RuntimeException;

class SeoUrlSafetyService
{
    public function validate(string $url): string
    {
        $parts = parse_url($url);
        if (! $parts || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || empty($parts['host']) || isset($parts['user'], $parts['pass'])) throw new RuntimeException('Only credential-free HTTP(S) URLs are permitted.');
        $host = strtolower($parts['host']);
        if ($host === 'localhost' || str_ends_with($host, '.localhost') || filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false && filter_var($host, FILTER_VALIDATE_IP)) throw new RuntimeException('Private, loopback, and link-local crawl destinations are not permitted.');
        return rtrim($url, '/');
    }
}
