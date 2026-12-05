<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Validation;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Models\ByteSize;
use Aratornv1\SeoChecker\Services\Support\Text;

final class SizeLimitValidator
{
    public function __construct(
        private readonly ByteSize $maxSize,
    ) {
    }

    public function isExceeded(int $bytes): bool
    {
        return $this->maxSize->isExceededBy($bytes);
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

    public function createTooLargeException(string $url): FetchException
    {
        return new FetchException(sprintf(
            'The response from %s exceeds the size limit (%s MB)',
            Text::shorten($url),
            rtrim(rtrim(number_format($this->maxSize->megabytes(), 2, '.', ''), '0'), '.'),
        ));
    }
}
