<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Tests;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Interfaces\TransportInterface;
use Aratornv1\SeoChecker\Models\HttpResponse;
use Aratornv1\SeoChecker\Services\Http\PageFetcher;
use PHPUnit\Framework\TestCase;

final class PageFetcherWithFakeTransportTest extends TestCase
{
    public function testFetchUsesTheInjectedTransport(): void
    {
        $fetcher = $this->fetcherReturning(new HttpResponse('<p>fake</p>', 200, 'text/html; charset=utf-8'));

        self::assertSame('<p>fake</p>', $fetcher->fetch('https://example.com')->html);
    }

    public function testResponseFromAnyTransportIsValidated(): void
    {
        $fetcher = $this->fetcherReturning(new HttpResponse('gone', 404, 'text/html'));

        $this->expectException(FetchException::class);
        $this->expectExceptionMessage('404');

        $fetcher->fetch('https://example.com');
    }

    public function testCredentialsAreRemovedFromTheFinalUrl(): void
    {
        $response = new HttpResponse('<p>x</p>', 200, 'text/html', 'https://user:s3cret@example.com/a?b=c@d');

        self::assertSame(
            'https://example.com/a?b=c@d',
            $this->fetcherReturning($response)->fetch('https://example.com')->url,
        );
    }

    public function testAFailureAfterARedirectNamesTheFinalUrl(): void
    {
        $response = new HttpResponse('gone', 404, 'text/html', 'https://user:s3cret@example.com/new');

        $this->expectException(FetchException::class);
        $this->expectExceptionMessage('HTTP status 404 for https://example.com/new (redirected from https://example.com/old)');

        $this->fetcherReturning($response)->fetch('https://example.com/old');
    }

    public function testALongFinalUrlIsShortenedInTheError(): void
    {
        $response = new HttpResponse('gone', 404, 'text/html', 'https://example.com/' . str_repeat('a', 5_000));

        try {
            $this->fetcherReturning($response)->fetch('https://example.com/old');
            self::fail('A 404 response must be rejected.');
        } catch (FetchException $exception) {
            self::assertLessThan(300, mb_strlen($exception->getMessage()));
            self::assertStringContainsString('redirected from https://example.com/old', $exception->getMessage());
        }
    }

    private function fetcherReturning(HttpResponse $response): PageFetcher
    {
        return new PageFetcher(new class ($response) implements TransportInterface {
            public function __construct(private readonly HttpResponse $response)
            {
            }

            public function request(string $url): HttpResponse
            {
                return $this->response;
            }
        });
    }
}
