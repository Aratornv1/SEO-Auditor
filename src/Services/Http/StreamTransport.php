<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Http;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Interfaces\TransportInterface;
use Aratornv1\SeoChecker\Models\HttpResponse;
use Aratornv1\SeoChecker\Validation\SizeLimitValidator;

final class StreamTransport implements TransportInterface
{
    private const READ_CHUNK = 8192;

    /**
     * @param non-empty-string $userAgent
     */
    public function __construct(
        private readonly int $timeoutSeconds,
        private readonly string $userAgent,
        private readonly SizeLimitValidator $sizeLimit,
        private readonly int $maxRedirects = 5,
    ) {
    }

    public function request(string $url): HttpResponse
    {
        $deadline = microtime(true) + $this->timeoutSeconds;

        $stream = @fopen($url, 'rb', false, $this->createContext());
        if ($stream === false) {
            $reason = error_get_last()['message'] ?? 'unknown error';
            throw new FetchException(sprintf('Could not download %s: %s', $url, $reason));
        }

        try {
            $body = $this->readBody($url, $stream, $deadline);
            $meta = stream_get_meta_data($stream);
        } finally {
            fclose($stream);
        }

        $headers = array_values(array_filter((array) ($meta['wrapper_data'] ?? []), 'is_string'));

        return new HttpResponse(
            $body,
            HttpHeaders::statusCode($headers),
            HttpHeaders::value($headers, 'Content-Type'),
        );
    }

    /**
     * @return resource
     */
    private function createContext()
    {
        return stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => $this->timeoutSeconds,
                'follow_location' => 1,
                'max_redirects' => $this->maxRedirects,
                'user_agent' => $this->userAgent,
                'ignore_errors' => true,
                'header' => "Accept: text/html,application/xhtml+xml\r\n",
            ],
        ]);
    }

    /**
     * @param resource $stream
     */
    private function readBody(string $url, $stream, float $deadline): string
    {
        $body = '';

        while (!feof($stream)) {
            $remaining = $deadline - microtime(true);
            if ($remaining <= 0) {
                throw $this->timedOut($url);
            }

            stream_set_timeout($stream, max(1, (int) ceil($remaining)));

            $chunk = fread($stream, self::READ_CHUNK);

            if ($chunk === false) {
                throw new FetchException(sprintf('Could not read the response from %s', $url));
            }

            if ($chunk === '' && stream_get_meta_data($stream)['timed_out'] === true) {
                throw $this->timedOut($url);
            }

            $body .= $chunk;

            $this->sizeLimit->assertWithinLimit($url, strlen($body));
        }

        return $body;
    }

    private function timedOut(string $url): FetchException
    {
        return new FetchException(sprintf(
            'Timed out waiting for a response from %s (%d s)',
            $url,
            $this->timeoutSeconds,
        ));
    }
}
