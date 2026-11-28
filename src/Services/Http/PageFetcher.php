<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Http;

use Aratornv1\SeoChecker\Interfaces\HtmlProviderInterface;
use Aratornv1\SeoChecker\Interfaces\TransportInterface;
use Aratornv1\SeoChecker\Validation\ResponseValidator;
use Aratornv1\SeoChecker\Validation\SizeLimitValidator;
use Aratornv1\SeoChecker\Validation\UrlValidator;

/**
 * Provides page HTML from the web as UTF-8: validates the address, requests
 * it through a transport, validates the response and converts its charset.
 *
 * Uses cURL when the extension is available and falls back to PHP streams
 * otherwise. Both transports go through the same validation, so callers get
 * identical behaviour and a FetchException for every failure.
 */
final class PageFetcher implements HtmlProviderInterface
{
    /**
     * Default response size limit: 2 MiB. Real pages are well below this
     * (typically under 700 KB), while memory use grows with page size
     * (roughly 30x the HTML size once parsed into a DOM), so the cap keeps
     * the worst case bounded.
     */
    public const DEFAULT_MAX_BYTES = 2 * 1024 * 1024;

    /**
     * @param int              $timeoutSeconds total time allowed for one request (both transports)
     * @param int              $maxBytes       responses larger than this are rejected
     * @param non-empty-string $userAgent      sent with every request
     * @param bool             $preferCurl     set to false to force the streams transport
     */
    public function __construct(
        private readonly int $timeoutSeconds = 10,
        private readonly int $maxBytes = self::DEFAULT_MAX_BYTES,
        private readonly string $userAgent = 'seo-checker/1.0 (+https://github.com/Aratornv1/SEO-Auditor)',
        private readonly bool $preferCurl = true,
        private readonly UrlValidator $urlValidator = new UrlValidator(),
        private readonly ResponseValidator $responseValidator = new ResponseValidator(),
    ) {
    }

    public function fetch(string $url): string
    {
        $this->urlValidator->assertValid($url);

        $response = $this->createTransport()->request($url);

        $this->responseValidator->assertValid($url, $response);

        // The DOM loader expects UTF-8, so pages in other encodings are converted here.
        return Charset::toUtf8($response->body, $response->contentType);
    }

    private function createTransport(): TransportInterface
    {
        $sizeLimit = new SizeLimitValidator($this->maxBytes);

        return $this->preferCurl && extension_loaded('curl')
            ? new CurlTransport($this->timeoutSeconds, $this->userAgent, $sizeLimit)
            : new StreamTransport($this->timeoutSeconds, $this->userAgent, $sizeLimit);
    }
}
