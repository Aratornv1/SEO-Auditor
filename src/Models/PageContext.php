<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Models;

use DOMXPath;

final readonly class PageContext
{
    /**
     * @param array<string, list<string>> $headers lower-case header names
     */
    public function __construct(
        public string $url,
        public DOMXPath $xpath,
        public array $headers = [],
        public ?string $requestedUrl = null,
    ) {
    }

    /**
     * @return list<string>
     */
    public function headerValues(string $name): array
    {
        return $this->headers[strtolower($name)] ?? [];
    }

    public function isHttps(): bool
    {
        return self::usesHttps($this->url);
    }

    public function wasDowngradedFromHttps(): bool
    {
        return $this->requestedUrl !== null && self::usesHttps($this->requestedUrl) && !$this->isHttps();
    }

    private static function usesHttps(string $url): bool
    {
        return str_starts_with(strtolower($url), 'https://');
    }
}
