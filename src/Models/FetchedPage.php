<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Models;

final readonly class FetchedPage
{
    /**
     * @param array<string, list<string>> $headers lower-case header names
     */
    public function __construct(
        public string $url,
        public string $html,
        public array $headers = [],
    ) {
    }
}
