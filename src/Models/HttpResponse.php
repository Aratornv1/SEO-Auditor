<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Models;

final readonly class HttpResponse
{
    /**
     * @param array<string, list<string>> $headers lower-case header names
     */
    public function __construct(
        public string $body,
        public int $status,
        public string $contentType,
        public string $url = '',
        public array $headers = [],
    ) {
    }
}
