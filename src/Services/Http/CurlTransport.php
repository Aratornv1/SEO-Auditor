<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Http;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Interfaces\TransportInterface;
use Aratornv1\SeoChecker\Models\HttpResponse;
use Aratornv1\SeoChecker\Validation\SizeLimitValidator;

final class CurlTransport implements TransportInterface
{
    /**
     * @param non-empty-string $userAgent
     */
    public function __construct(
        private readonly int $timeoutSeconds,
        private readonly string $userAgent,
        private readonly SizeLimitValidator $sizeLimit,
    ) {
    }

    public function request(string $url): HttpResponse
    {
        $body = '';
        $tooLarge = false;
        $sizeLimit = $this->sizeLimit;

        $handle = curl_init($url);
        if ($handle === false) {
            throw new FetchException('Could not initialise cURL');
        }

        curl_setopt_array($handle, [
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => self::MAX_REDIRECTS,
            CURLOPT_CONNECTTIMEOUT => min(5, $this->timeoutSeconds),
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_USERAGENT => $this->userAgent,
            CURLOPT_ENCODING => '',
            CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml'],
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_WRITEFUNCTION => static function (
                $curl,
                string $chunk,
            ) use (
                &$body,
                &$tooLarge,
                $sizeLimit,
            ): int {
                $body .= $chunk;

                if ($sizeLimit->isExceeded(strlen($body))) {
                    $tooLarge = true;

                    return 0;
                }

                return strlen($chunk);
            },
        ]);

        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA') && ini_get('curl.cainfo') === '') {
            curl_setopt($handle, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
        }

        $ok = curl_exec($handle);

        if ($tooLarge) {
            throw $this->sizeLimit->createTooLargeException($url);
        }

        if ($ok === false) {
            throw new FetchException(sprintf('Could not download %s: %s', $url, curl_error($handle)));
        }

        return new HttpResponse(
            $body,
            (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE),
            (string) curl_getinfo($handle, CURLINFO_CONTENT_TYPE),
        );
    }
}
