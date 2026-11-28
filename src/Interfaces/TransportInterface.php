<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Interfaces;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Models\HttpResponse;

/**
 * Sends one HTTP GET request and returns the raw response.
 *
 * Every implementation must allow only http(s), follow at most MAX_REDIRECTS
 * redirects, and enforce both a total time limit and a size limit.
 */
interface TransportInterface
{
    public const MAX_REDIRECTS = 5;

    /**
     * @throws FetchException when no complete response can be received
     */
    public function request(string $url): HttpResponse;
}
