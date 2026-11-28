<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Validation;

use Aratornv1\SeoChecker\Exception\FetchException;

/**
 * Checks that an address can be downloaded: an http(s) URL with a host.
 */
final class UrlValidator
{
    /**
     * @throws FetchException
     */
    public function assertValid(string $url): void
    {
        $scheme = parse_url($url, PHP_URL_SCHEME);
        if (!is_string($scheme) || !in_array(strtolower($scheme), ['http', 'https'], true)) {
            throw new FetchException(sprintf('Unsupported URL scheme: %s (http or https is required)', $url));
        }

        if (parse_url($url, PHP_URL_HOST) === null) {
            throw new FetchException(sprintf('Invalid URL: %s', $url));
        }
    }
}
