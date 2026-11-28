<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Models;

final class HttpResponse
{
    public function __construct(
        public readonly string $body,
        public readonly int $status,
        public readonly string $contentType,
    ) {
    }
}
