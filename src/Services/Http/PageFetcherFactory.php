<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Http;

use Aratornv1\SeoChecker\Models\ByteSize;

final class PageFetcherFactory
{
    public function __construct(
        private readonly ?bool $useCurl = null,
    ) {
    }

    public function create(ByteSize $maxSize): AbstractPageFetcher
    {
        return ($this->useCurl ?? extension_loaded('curl'))
            ? new CurlPageFetcher(maxSize: $maxSize)
            : new StreamPageFetcher(maxSize: $maxSize);
    }
}
