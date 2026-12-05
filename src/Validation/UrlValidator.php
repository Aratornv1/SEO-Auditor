<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Validation;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Services\Support\Text;
use Aratornv1\SeoChecker\Services\Support\Url;

final class UrlValidator
{
    public const CREDENTIALS_REJECTED = 'Credentials in the URL are not supported.';

    /**
     * @throws FetchException
     */
    public function assertValid(string $url): void
    {
        if (Url::hasCredentials($url)) {
            throw new FetchException(self::CREDENTIALS_REJECTED);
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        if (!is_string($scheme) || !in_array(strtolower($scheme), ['http', 'https'], true)) {
            throw new FetchException(sprintf(
                'Unsupported URL scheme: %s (http or https is required)',
                Text::shorten($url),
            ));
        }

        if (parse_url($url, PHP_URL_HOST) === null) {
            throw new FetchException(sprintf('Invalid URL: %s', Text::shorten($url)));
        }
    }
}
