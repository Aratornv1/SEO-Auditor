<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Http;

use Aratornv1\SeoChecker\Interfaces\HtmlProviderInterface;
use Aratornv1\SeoChecker\Interfaces\TransportInterface;
use Aratornv1\SeoChecker\Models\ByteSize;
use Aratornv1\SeoChecker\Validation\ResponseValidator;
use Aratornv1\SeoChecker\Validation\SizeLimitValidator;
use Aratornv1\SeoChecker\Validation\UrlValidator;

abstract class AbstractPageFetcher implements HtmlProviderInterface
{
    public const DEFAULT_MAX_BYTES = 2 * 1024 * 1024;

    /**
     * @param non-empty-string $userAgent
     */
    public function __construct(
        private readonly int $timeoutSeconds = 10,
        private readonly ByteSize $maxSize = new ByteSize(self::DEFAULT_MAX_BYTES),
        private readonly string $userAgent = 'seo-checker/1.0 (+https://github.com/Aratornv1/SEO-Auditor)',
        private readonly UrlValidator $urlValidator = new UrlValidator(),
        private readonly ResponseValidator $responseValidator = new ResponseValidator(),
    ) {
    }

    final public function fetch(string $url): string
    {
        $this->urlValidator->assertValid($url);

        $transport = $this->createTransport(
            $this->timeoutSeconds,
            $this->userAgent,
            new SizeLimitValidator($this->maxSize),
        );
        $response = $transport->request($url);

        $this->responseValidator->assertValid($url, $response);

        return Charset::toUtf8($response->body, $response->contentType);
    }

    /**
     * @param non-empty-string $userAgent
     */
    abstract protected function createTransport(
        int $timeoutSeconds,
        string $userAgent,
        SizeLimitValidator $sizeLimit,
    ): TransportInterface;
}
