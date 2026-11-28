<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Validation;

use Aratornv1\SeoChecker\Exception\FetchException;

/**
 * Keeps a response within the size limit. Transports call it while the body
 * is still downloading, so an oversized response is aborted early.
 */
final class SizeLimitValidator
{
    public function __construct(
        private readonly int $maxBytes,
    ) {
    }

    public function isExceeded(int $bytes): bool
    {
        return $bytes > $this->maxBytes;
    }

    /**
     * @throws FetchException
     */
    public function assertWithinLimit(string $url, int $bytes): void
    {
        if ($this->isExceeded($bytes)) {
            throw $this->createTooLargeException($url);
        }
    }

    /**
     * For callers that cannot throw at the moment the limit is crossed
     * (a cURL callback) and have to report it afterwards.
     */
    public function createTooLargeException(string $url): FetchException
    {
        return new FetchException(sprintf(
            'The response from %s exceeds the size limit (%s MB)',
            $url,
            rtrim(rtrim(number_format($this->maxBytes / 1048576, 2, '.', ''), '0'), '.'),
        ));
    }
}
