<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Tests;

use Aratornv1\SeoChecker\Models\ByteSize;
use Aratornv1\SeoChecker\Services\Http\CurlTransport;
use Aratornv1\SeoChecker\Services\Http\PageFetcher;
use Aratornv1\SeoChecker\Services\Http\PageFetcherFactory;
use PHPUnit\Framework\TestCase;

final class PageFetcherFactoryTest extends TestCase
{
    public function testCreatesAPageFetcher(): void
    {
        self::assertInstanceOf(PageFetcher::class, (new PageFetcherFactory())->create(new ByteSize(1024)));
    }

    public function testCreatesTheCurlTransport(): void
    {
        $transport = (new PageFetcherFactory())->createTransport(new ByteSize(1024), 5);

        self::assertInstanceOf(CurlTransport::class, $transport);
    }
}
