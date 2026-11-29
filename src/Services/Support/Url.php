<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Support;

final class Url
{
    private function __construct()
    {
    }

    public static function isAbsoluteHttp(string $url): bool
    {
        return preg_match('#^https?://[^\s/]+#i', $url) === 1;
    }

    public static function hasCredentials(string $url): bool
    {
        return preg_match('#^\s*(?:[a-z][a-z0-9+.-]*:[/\\\\]*)?[^/?\#]*@#i', $url) === 1;
    }

    public static function normalize(string $url): string
    {
        $parts = parse_url($url);

        if ($parts === false || !isset($parts['scheme'], $parts['host'])) {
            return $url;
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);

        $defaultPort = $scheme === 'https' ? 443 : 80;
        $port = isset($parts['port']) && $parts['port'] !== $defaultPort ? ':' . $parts['port'] : '';

        $path = rtrim($parts['path'] ?? '', '/');
        $query = isset($parts['query']) ? '?' . $parts['query'] : '';

        return $scheme . '://' . $host . $port . $path . $query;
    }
}
