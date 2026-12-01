<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Tests;

use Aratornv1\SeoChecker\Models\ByteSize;
use Aratornv1\SeoChecker\Services\Http\CurlTransport;
use Aratornv1\SeoChecker\Services\Http\PageFetcher;
use Aratornv1\SeoChecker\Services\Http\PageFetcherFactory;
use Aratornv1\SeoChecker\Services\Http\StreamTransport;
use PHPUnit\Framework\TestCase;

final class PageFetcherFactoryTest extends TestCase
{
    public function testCreatesAPageFetcher(): void
    {
        $fetcher = (new PageFetcherFactory(useCurl: false))->create(new ByteSize(1024));

        self::assertInstanceOf(PageFetcher::class, $fetcher);
    }

    public function testCreatesTheCurlTransportWhenCurlIsUsed(): void
    {
        $transport = (new PageFetcherFactory(useCurl: true))->createTransport(new ByteSize(1024), 5);

        self::assertInstanceOf(CurlTransport::class, $transport);
    }

    public function testCreatesTheStreamTransportWhenCurlIsNotUsed(): void
    {
        $transport = (new PageFetcherFactory(useCurl: false))->createTransport(new ByteSize(1024), 5);

        self::assertInstanceOf(StreamTransport::class, $transport);
    }

    public function testFollowsTheLoadedExtensionsByDefault(): void
    {
        $transport = (new PageFetcherFactory())->createTransport(new ByteSize(1024), 5);

        self::assertInstanceOf(
            extension_loaded('curl') ? CurlTransport::class : StreamTransport::class,
            $transport,
        );
    }
}
