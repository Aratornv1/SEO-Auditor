<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Http;

use Aratornv1\SeoChecker\Interfaces\HtmlProviderInterface;
use Aratornv1\SeoChecker\Interfaces\TransportInterface;
use Aratornv1\SeoChecker\Models\ByteSize;
use Aratornv1\SeoChecker\Validation\ResponseValidator;
use Aratornv1\SeoChecker\Validation\SizeLimitValidator;
use Aratornv1\SeoChecker\Validation\UrlValidator;

/**
 * Provides page HTML from the web as UTF-8: validates the address, requests
 * it through a transport, validates the response and converts its charset.
 *
 * This is the creator of the Factory Method pattern. The download algorithm
 * lives here, and a subclass decides which TransportInterface it uses by
 * implementing createTransport(). Every transport goes through the same
 * validation, so callers get identical behaviour and a FetchException for
 * every failure.
 */
abstract class AbstractPageFetcher implements HtmlProviderInterface
{
    /**
     * Default response size limit: 2 MiB. Real pages are well below this
     * (typically under 700 KB), while memory use grows with page size
     * (roughly 30x the HTML size once parsed into a DOM), so the cap keeps
     * the worst case bounded.
     */
    public const DEFAULT_MAX_BYTES = 2 * 1024 * 1024;

    /**
     * @param int              $timeoutSeconds total time allowed for one request
     * @param ByteSize         $maxSize        responses larger than this are rejected
     * @param non-empty-string $userAgent      sent with every request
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

        // The DOM loader expects UTF-8, so pages in other encodings are converted here.
        return Charset::toUtf8($response->body, $response->contentType);
    }

    /**
     * The factory method.
     *
     * @param non-empty-string $userAgent
     */
    abstract protected function createTransport(
        int $timeoutSeconds,
        string $userAgent,
        SizeLimitValidator $sizeLimit,
    ): TransportInterface;
}
