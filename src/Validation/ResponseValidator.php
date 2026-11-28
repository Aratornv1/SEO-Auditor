<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Validation;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Models\HttpResponse;

/**
 * Checks that a received response is a web page that can be audited.
 */
final class ResponseValidator
{
    /**
     * @throws FetchException
     */
    public function assertValid(string $url, HttpResponse $response): void
    {
        $this->assertSuccessfulStatus($url, $response->status);
        $this->assertHtml($url, $response->contentType);

        if (trim($response->body) === '') {
            throw new FetchException(sprintf('Empty response from %s', $url));
        }
    }

    /**
     * Anything but 2xx is a failure: 4xx/5xx are errors, and a lingering 3xx
     * means redirects ended without reaching a page. Status 0 means the
     * response had no readable status line.
     */
    private function assertSuccessfulStatus(string $url, int $status): void
    {
        if ($status < 200 || $status >= 300) {
            throw new FetchException($status === 0
                ? sprintf('The server returned an invalid response for %s', $url)
                : sprintf('The server responded with HTTP status %d for %s', $status, $url));
        }
    }

    /**
     * A missing Content-Type is tolerated (some servers omit it). Only real
     * web pages are accepted: feeds, SVG and other XML types are not.
     */
    private function assertHtml(string $url, string $contentType): void
    {
        if ($contentType === '') {
            return;
        }

        if (preg_match('#^\s*(text/html|application/xhtml\+xml)\s*(;|$)#i', $contentType) !== 1) {
            throw new FetchException(sprintf('%s is not an HTML page (Content-Type: %s)', $url, $contentType));
        }
    }
}
