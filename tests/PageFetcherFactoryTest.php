<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Tests;

use Aratornv1\SeoChecker\Models\ByteSize;
use Aratornv1\SeoChecker\Services\Http\CurlPageFetcher;
use Aratornv1\SeoChecker\Services\Http\PageFetcherFactory;
use Aratornv1\SeoChecker\Services\Http\StreamPageFetcher;
use PHPUnit\Framework\TestCase;

final class PageFetcherFactoryTest extends TestCase
{
    public function testCreatesTheCurlFetcherWhenCurlIsUsed(): void
    {
        $fetcher = (new PageFetcherFactory(useCurl: true))->create(new ByteSize(1024));

        self::assertInstanceOf(CurlPageFetcher::class, $fetcher);
    }

    public function testCreatesTheStreamFetcherWhenCurlIsNotUsed(): void
    {
        $fetcher = (new PageFetcherFactory(useCurl: false))->create(new ByteSize(1024));

        self::assertInstanceOf(StreamPageFetcher::class, $fetcher);
    }

    public function testFollowsTheLoadedExtensionsByDefault(): void
    {
        $fetcher = (new PageFetcherFactory())->create(new ByteSize(1024));

        self::assertInstanceOf(
            extension_loaded('curl') ? CurlPageFetcher::class : StreamPageFetcher::class,
            $fetcher,
        );
    }
}
