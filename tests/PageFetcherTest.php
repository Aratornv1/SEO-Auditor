<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Tests;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Models\ByteSize;
use Aratornv1\SeoChecker\Interfaces\HtmlProviderInterface;
use Aratornv1\SeoChecker\Services\Http\PageFetcherFactory;
use Aratornv1\SeoChecker\Services\XPathFactory;
use Aratornv1\SeoChecker\Tests\Support\LocalServer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PageFetcherTest extends TestCase
{
    private static LocalServer $server;

    public static function setUpBeforeClass(): void
    {
        self::$server = new LocalServer();
        self::$server->start(__DIR__ . '/Fixtures/router.php');
    }

    public static function tearDownAfterClass(): void
    {
        self::$server->stop();
    }

    public function testFetchesHtml(): void
    {
        $html = $this->fetcher()->fetch(self::$server->url('/ok'))->html;

        self::assertStringContainsString('<title>Fixture page</title>', $html);
        self::assertStringContainsString('Привіт', $html);
    }

    public function testFollowsRedirects(): void
    {
        $html = $this->fetcher()->fetch(self::$server->url('/redirect'))->html;

        self::assertStringContainsString('Fixture page', $html);
    }

    public function testDecodesCompressedResponse(): void
    {
        $html = $this->fetcher()->fetch(self::$server->url('/gzip'))->html;

        self::assertStringContainsString('Compressed page', $html);
    }

    public function testToleratesMissingContentType(): void
    {
        $html = $this->fetcher()->fetch(self::$server->url('/no-content-type'))->html;

        self::assertStringContainsString('No content type', $html);
    }

    public function testRejectsHttpErrorStatus(): void
    {
        $this->expectException(FetchException::class);
        $this->expectExceptionMessage('404');

        $this->fetcher()->fetch(self::$server->url('/missing'));
    }

    public function testRejectsServerError(): void
    {
        $this->expectException(FetchException::class);
        $this->expectExceptionMessage('500');

        $this->fetcher()->fetch(self::$server->url('/error'));
    }

    public function testRejectsNonHtmlContentType(): void
    {
        $this->expectException(FetchException::class);
        $this->expectExceptionMessage('application/json');

        $this->fetcher()->fetch(self::$server->url('/json'));
    }

    public function testRejectsEmptyBody(): void
    {
        $this->expectException(FetchException::class);
        $this->expectExceptionMessage('Empty response');

        $this->fetcher()->fetch(self::$server->url('/empty'));
    }

    public function testRejectsOversizedResponse(): void
    {
        $this->expectException(FetchException::class);
        $this->expectExceptionMessage('size limit');

        $this->fetcher(maxBytes: 5_000)->fetch(self::$server->url('/big'));
    }

    public function testRejectsRedirectLoop(): void
    {
        $this->expectException(FetchException::class);

        $this->fetcher()->fetch(self::$server->url('/redirect-loop'));
    }

    public function testDoesNotFollowRedirectToLocalFile(): void
    {
        $this->expectException(FetchException::class);

        $this->fetcher()->fetch(self::$server->url('/redirect-to-file'));
    }

    public function testUnreachableHostFails(): void
    {
        $this->expectException(FetchException::class);
        $this->expectExceptionMessage('Could not');

        $this->fetcher(timeout: 2)->fetch('http://127.0.0.1:1/');
    }

    public function testAnOversizedPageAfterARedirectNamesBothAddresses(): void
    {
        $this->expectException(FetchException::class);
        $this->expectExceptionMessageMatches('~/big exceeds the size limit .*redirected from \S+/redirect-to-big~');

        $this->fetcher(maxBytes: 5_000)->fetch(self::$server->url('/redirect-to-big'));
    }

    public function testAConnectionFailureAfterARedirectNamesBothAddresses(): void
    {
        $this->expectException(FetchException::class);
        $this->expectExceptionMessageMatches('~Could not download http://127\.0\.0\.1:1/.*redirected from \S+/redirect-to-closed-port~s');

        $this->fetcher(timeout: 2)->fetch(self::$server->url('/redirect-to-closed-port'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidUrlProvider(): iterable
    {
        yield 'ftp scheme' => ['ftp://example.com/file'];
        yield 'file scheme' => ['file:///etc/passwd'];
        yield 'no scheme' => ['example.com'];
        yield 'javascript scheme' => ['javascript:alert(1)'];
        yield 'missing host' => ['http:///path'];
    }

    #[DataProvider('invalidUrlProvider')]
    public function testRejectsInvalidUrls(string $url): void
    {
        $this->expectException(FetchException::class);

        $this->fetcher()->fetch($url);
    }

    public function testConvertsWindows1251ToUtf8ByHttpHeader(): void
    {
        $html = $this->fetcher()->fetch(self::$server->url('/cp1251-header'))->html;

        self::assertStringContainsString('Привіт, світе — тестова сторінка', $html);
        self::assertTrue(mb_check_encoding($html, 'UTF-8'));
    }

    public function testConvertsWindows1251ToUtf8ByMetaTag(): void
    {
        $html = $this->fetcher()->fetch(self::$server->url('/cp1251-meta'))->html;

        self::assertStringContainsString('Привіт, світе — тестова сторінка', $html);

        $title = (new XPathFactory())->create($html)->evaluate('string(//head/title)');

        self::assertSame('Привіт, світе — тестова сторінка', $title);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function nonPageProvider(): iterable
    {
        yield 'svg' => ['/svg', 'image/svg+xml'];
        yield 'rss feed' => ['/rss', 'application/rss+xml'];
    }

    #[DataProvider('nonPageProvider')]
    public function testRejectsNonPageXmlTypes(string $path, string $contentType): void
    {
        $this->expectException(FetchException::class);
        $this->expectExceptionMessage($contentType);

        $this->fetcher()->fetch(self::$server->url($path));
    }

    public function testTimesOutOnSlowServer(): void
    {
        $this->expectException(FetchException::class);

        $this->fetcher(timeout: 1)->fetch(self::$server->url('/slow'));
    }

    public function testTotalDeadlineAppliesToSlowDrippingResponse(): void
    {
        $started = microtime(true);

        try {
            $this->fetcher(timeout: 2)->fetch(self::$server->url('/drip'));
            self::fail('A response that drips for ~6 seconds must hit the 2 second total limit.');
        } catch (FetchException) {
        }

        self::assertLessThan(4.5, microtime(true) - $started);
    }

    private function fetcher(int $timeout = 5, int $maxBytes = 5_000_000): HtmlProviderInterface
    {
        return (new PageFetcherFactory())->create(new ByteSize($maxBytes), $timeout);
    }
}
