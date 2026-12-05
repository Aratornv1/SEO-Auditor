<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Validation;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Models\HttpResponse;
use Aratornv1\SeoChecker\Services\Support\Text;

final class ResponseValidator
{
    /**
     * @throws FetchException
     */
    public function assertValid(string $url, HttpResponse $response): void
    {
        $this->assertSuccessfulStatus($url, $response->status);
        $this->assertHtml($url, $response->contentType);

        $this->assertNotEmpty($url, $response->body);
    }

    /**
     * @throws FetchException
     */
    public function assertNotEmpty(string $url, string $body): void
    {
        if (trim($body) === '') {
            throw new FetchException(sprintf('Empty response from %s', Text::shorten($url)));
        }
    }

    private function assertSuccessfulStatus(string $url, int $status): void
    {
        if ($status < 200 || $status >= 300) {
            throw new FetchException($status === 0
                ? sprintf('The server returned an invalid response for %s', Text::shorten($url))
                : sprintf('The server responded with HTTP status %d for %s', $status, Text::shorten($url)));
        }
    }

    private function assertHtml(string $url, string $contentType): void
    {
        if ($contentType === '') {
            return;
        }

        if (preg_match('#^\s*(text/html|application/xhtml\+xml)\s*(;|$)#i', $contentType) !== 1) {
            throw new FetchException(sprintf(
                '%s is not an HTML page (Content-Type: %s)',
                Text::shorten($url),
                Text::shorten($contentType),
            ));
        }
    }
}
