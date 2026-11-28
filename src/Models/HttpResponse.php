<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Models;

/**
 * A raw HTTP response, before validation and charset conversion.
 */
final class HttpResponse
{
    /**
     * @param int    $status      HTTP status code of the final response, 0 when unreadable
     * @param string $contentType value of the Content-Type header, '' when absent
     */
    public function __construct(
        public readonly string $body,
        public readonly int $status,
        public readonly string $contentType,
    ) {
    }
}
