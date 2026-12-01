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

        self::assertSame('<p>fake</p>', $fetcher->fetch('https://example.com'));
    }

    public function testResponseFromAnyTransportIsValidated(): void
    {
        $fetcher = $this->fetcherReturning(new HttpResponse('gone', 404, 'text/html'));

        $this->expectException(FetchException::class);
        $this->expectExceptionMessage('404');

        $fetcher->fetch('https://example.com');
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
