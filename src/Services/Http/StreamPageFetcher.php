<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Http;

use Aratornv1\SeoChecker\Interfaces\TransportInterface;
use Aratornv1\SeoChecker\Validation\SizeLimitValidator;

/**
 * Downloads pages with PHP streams, for installations without cURL.
 */
final class StreamPageFetcher extends AbstractPageFetcher
{
    protected function createTransport(
        int $timeoutSeconds,
        string $userAgent,
        SizeLimitValidator $sizeLimit,
    ): TransportInterface {
        return new StreamTransport($timeoutSeconds, $userAgent, $sizeLimit);
    }
}
