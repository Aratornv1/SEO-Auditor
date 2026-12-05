<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Http;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Interfaces\NetworkPolicyInterface;
use Aratornv1\SeoChecker\Interfaces\TransportInterface;
use Aratornv1\SeoChecker\Models\HttpResponse;
use Aratornv1\SeoChecker\Services\Support\Text;
use Aratornv1\SeoChecker\Validation\SizeLimitValidator;
use Aratornv1\SeoChecker\Validation\UrlValidator;
use Closure;
use CurlHandle;

final class CurlTransport implements TransportInterface
{
    private const CONNECT_TIMEOUT_MS = 5000;
    private const REDIRECT_STATUSES = [301, 302, 303, 307, 308];

    /**
     * @param non-empty-string $userAgent
     */
    public function __construct(
        private readonly int $timeoutSeconds,
        private readonly string $userAgent,
        private readonly SizeLimitValidator $sizeLimit,
        private readonly int $maxRedirects = 5,
        private readonly ?NetworkPolicyInterface $networkPolicy = null,
        private readonly UrlValidator $urlValidator = new UrlValidator(),
    ) {
    }

    public function request(string $url): HttpResponse
    {
        if ($this->networkPolicy !== null) {
            return $this->requestWithPolicy($url, $this->networkPolicy);
        }

        return $this->send($url, $this->timeoutSeconds * 1000, [
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => $this->maxRedirects,
        ])[0];
    }

    private function requestWithPolicy(string $url, NetworkPolicyInterface $policy): HttpResponse
    {
        $deadline = microtime(true) + $this->timeoutSeconds;

        for ($redirects = 0; $redirects <= $this->maxRedirects; $redirects++) {
            $this->urlValidator->assertValid($url);
            $options = $this->policyOptions($url, $policy);
            $remaining = (int) (($deadline - microtime(true)) * 1000);

            if ($remaining <= 0) {
                throw new FetchException(sprintf('Timed out while downloading %s', Text::shorten($url)));
            }

            [$response, $redirectUrl] = $this->send($url, $remaining, $options);

            if ($redirectUrl === '' || !in_array($response->status, self::REDIRECT_STATUSES, true)) {
                return $response;
            }

            $url = $redirectUrl;
        }

        throw new FetchException(sprintf('Could not download %s: too many redirects', Text::shorten($url)));
    }

    /**
     * @return array<int, mixed>
     */
    private function policyOptions(string $url, NetworkPolicyInterface $policy): array
    {
        $addresses = $policy->addressesFor($url);
        $host = (string) parse_url($url, PHP_URL_HOST);

        $options = [
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROXY => '',
            CURLOPT_PREREQFUNCTION => static fn (CurlHandle $handle, string $address): int
                => $policy->allows($address) ? CURL_PREREQFUNC_OK : CURL_PREREQFUNC_ABORT,
        ];

        if (filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) === false) {
            $port = parse_url($url, PHP_URL_PORT)
                ?? (strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https' ? 443 : 80);
            $pinned = array_map(
                static fn (string $address): string => str_contains($address, ':') ? "[{$address}]" : $address,
                $addresses,
            );
            $options[CURLOPT_RESOLVE] = [sprintf('%s:%d:%s', $host, $port, implode(',', $pinned))];
        }

        return $options;
    }

    /**
     * @param array<int, mixed> $extraOptions
     *
     * @return array{HttpResponse, string}
     */
    private function send(string $url, int $timeoutMs, array $extraOptions): array
    {
        $handle = curl_init($url);
        if ($handle === false) {
            throw new FetchException('Could not initialise cURL');
        }

        $body = '';
        $tooLarge = false;

        curl_setopt_array(
            $handle,
            $this->buildOptions($this->createBodyWriter($body, $tooLarge), $timeoutMs) + $extraOptions,
        );

        $ok = curl_exec($handle);

        if ($tooLarge) {
            throw $this->sizeLimit->createTooLargeException($url);
        }

        if ($ok === false) {
            throw new FetchException(sprintf('Could not download %s: %s', $url, curl_error($handle)));
        }

        $response = new HttpResponse(
            $body,
            (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE),
            (string) curl_getinfo($handle, CURLINFO_CONTENT_TYPE),
        );

        return [$response, (string) curl_getinfo($handle, CURLINFO_REDIRECT_URL)];
    }

    /**
     * @param Closure(mixed, string): int $writeBody
     *
     * @return array<int, mixed>
     */
    private function buildOptions(Closure $writeBody, int $timeoutMs): array
    {
        $options = [
            CURLOPT_NOSIGNAL => true,
            CURLOPT_CONNECTTIMEOUT_MS => min(self::CONNECT_TIMEOUT_MS, $timeoutMs),
            CURLOPT_TIMEOUT_MS => $timeoutMs,
            CURLOPT_USERAGENT => $this->userAgent,
            CURLOPT_ENCODING => '',
            CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml'],
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_WRITEFUNCTION => $writeBody,
        ];

        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA') && ini_get('curl.cainfo') === '') {
            $options[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA;
        }

        return $options;
    }

    /**
     * @return Closure(mixed, string): int
     */
    private function createBodyWriter(string &$body, bool &$tooLarge): Closure
    {
        $sizeLimit = $this->sizeLimit;

        return static function (mixed $curl, string $chunk) use (&$body, &$tooLarge, $sizeLimit): int {
            $body .= $chunk;

            if ($sizeLimit->isExceeded(strlen($body))) {
                $tooLarge = true;

                return 0;
            }

            return strlen($chunk);
        };
    }
}
