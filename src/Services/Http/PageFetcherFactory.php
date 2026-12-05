<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Http;

use Aratornv1\SeoChecker\Interfaces\HtmlProviderInterface;
use Aratornv1\SeoChecker\Interfaces\NetworkPolicyInterface;
use Aratornv1\SeoChecker\Interfaces\TransportInterface;
use Aratornv1\SeoChecker\Models\ByteSize;
use Aratornv1\SeoChecker\Validation\SizeLimitValidator;

final class PageFetcherFactory
{
    private const USER_AGENT = 'seo-checker/4.0 (+https://github.com/Aratornv1/SEO-Auditor)';

    public function create(
        ByteSize $maxSize,
        int $timeoutSeconds = 10,
        ?NetworkPolicyInterface $networkPolicy = null,
    ): HtmlProviderInterface {
        return new PageFetcher($this->createTransport($maxSize, $timeoutSeconds, $networkPolicy));
    }

    public function createTransport(
        ByteSize $maxSize,
        int $timeoutSeconds,
        ?NetworkPolicyInterface $networkPolicy = null,
    ): TransportInterface {
        return new CurlTransport(
            $timeoutSeconds,
            self::USER_AGENT,
            new SizeLimitValidator($maxSize),
            networkPolicy: $networkPolicy,
        );
    }
}
