<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Tests;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Interfaces\TransportInterface;
use Aratornv1\SeoChecker\Models\ByteSize;
use Aratornv1\SeoChecker\Models\HttpResponse;
use Aratornv1\SeoChecker\Services\Http\AbstractPageFetcher;
use Aratornv1\SeoChecker\Validation\SizeLimitValidator;
use PHPUnit\Framework\TestCase;

/**
 * A subclass supplies its own transport, and the base class runs the same
 * download algorithm with it. No network is involved.
 */
final class PageFetcherFactoryMethodTest extends TestCase
{
    public function testFetchUsesTheTransportCreatedByTheSubclass(): void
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

    public function testFactoryMethodReceivesTheSizeLimit(): void
    {
        $fetcher = new class (maxSize: new ByteSize(100)) extends AbstractPageFetcher {
            public ?SizeLimitValidator $sizeLimit = null;

            protected function createTransport(
                int $timeoutSeconds,
                string $userAgent,
                SizeLimitValidator $sizeLimit,
            ): TransportInterface {
                $this->sizeLimit = $sizeLimit;

                return new class implements TransportInterface {
                    public function request(string $url): HttpResponse
                    {
                        return new HttpResponse('<p>x</p>', 200, 'text/html');
                    }
                };
            }
        };

        $fetcher->fetch('https://example.com');

        self::assertNotNull($fetcher->sizeLimit);
        self::assertFalse($fetcher->sizeLimit->isExceeded(100));
        self::assertTrue($fetcher->sizeLimit->isExceeded(101));
    }

    private function fetcherReturning(HttpResponse $response): AbstractPageFetcher
    {
        $transport = new class ($response) implements TransportInterface {
            public function __construct(private readonly HttpResponse $response)
            {
            }

            public function request(string $url): HttpResponse
            {
                return $this->response;
            }
        };

        return new class ($transport) extends AbstractPageFetcher {
            public function __construct(private readonly TransportInterface $transport)
            {
                parent::__construct();
            }

            protected function createTransport(
                int $timeoutSeconds,
                string $userAgent,
                SizeLimitValidator $sizeLimit,
            ): TransportInterface {
                return $this->transport;
            }
        };
    }
}
