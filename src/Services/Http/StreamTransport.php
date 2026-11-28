<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Http;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Interfaces\TransportInterface;
use Aratornv1\SeoChecker\Models\HttpResponse;
use Aratornv1\SeoChecker\Validation\SizeLimitValidator;

/**
 * Sends the request with PHP streams, for installations without cURL.
 */
final class StreamTransport implements TransportInterface
{
    // Chunk size of one read; the deadline is checked between chunks.
    private const READ_CHUNK = 8192;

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
        // The "timeout" context option is an idle timeout per read, not a total
        // one, so a total deadline is enforced manually in the read loop.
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
                'max_redirects' => self::MAX_REDIRECTS,
                'user_agent' => $this->userAgent,
                // Read the body even on 4xx/5xx so the status can be reported.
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

            // Never wait on a single read longer than what is left of the total budget.
            stream_set_timeout($stream, max(1, (int) ceil($remaining)));

            $chunk = fread($stream, self::READ_CHUNK);

            if ($chunk === false) {
                throw new FetchException(sprintf('Could not read the response from %s', $url));
            }

            // The "timed_out" flag alone is unreliable: PHP also raises it on
            // reads that returned data instantly. A real idle timeout is an
            // empty read together with the flag.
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
