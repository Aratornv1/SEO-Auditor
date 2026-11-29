<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Models;

final readonly class HttpResponse
{
    public function __construct(
        public string $body,
        public int $status,
        public string $contentType,
    ) {
    }
}
