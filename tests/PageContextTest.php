<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Tests;

use Aratornv1\SeoChecker\Models\AuditReport;
use Aratornv1\SeoChecker\Models\ByteSize;
use Aratornv1\SeoChecker\Models\PageContext;
use Aratornv1\SeoChecker\Services\Analyzer;
use Aratornv1\SeoChecker\Services\Http\PageFetcherFactory;
use Aratornv1\SeoChecker\Services\Rules\MixedContentRule;
use Aratornv1\SeoChecker\Services\Rules\RobotsMetaRule;
use Aratornv1\SeoChecker\Services\XPathFactory;
use Aratornv1\SeoChecker\Tests\Support\LocalServer;
use Aratornv1\SeoChecker\Tests\Support\RunsRules;
use Aratornv1\SeoChecker\View\ConsoleView;
use Aratornv1\SeoChecker\View\JsonView;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PageContextTest extends TestCase
{
    use RunsRules;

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

    public function testMixedContentDoesNotApplyToAPlainHttpPage(): void
    {
        $html = '<script src="http://example.com/a.js"></script>';

        $outcome = $this->runRule(new MixedContentRule(), $html, 'http://example.com');

        self::assertSame('success', $outcome->status->value);
        self::assertStringContainsString('not served over HTTPS', $outcome->message);
    }

    /**
     * @return iterable<string, array{list<string>, string}>
     */
    public static function headerProvider(): iterable
    {
        yield 'noindex' => [['noindex'], 'error'];
        yield 'none, any case' => [['NONE'], 'error'];
        yield 'second header' => [['max-snippet: -1', 'noindex'], 'error'];
        yield 'after a directive with a value' => [['max-image-preview: large, noindex'], 'error'];
        yield 'for googlebot' => [['googlebot: noindex, nofollow'], 'error'];
        yield 'for another bot' => [['bingbot: noindex'], 'success'];
        yield 'nofollow' => [['nofollow'], 'warning'];
        yield 'value that is not a directive' => [['max-image-preview: none'], 'success'];
        yield 'googlebot after a general directive' => [['all, googlebot: noindex'], 'error'];
        yield 'googlebot after a directive with a value' => [['max-snippet:-1, googlebot: noindex'], 'error'];
        yield 'googlebot after another bot' => [['bingbot: nofollow, googlebot: noindex'], 'error'];
        yield 'another bot covers the following directives' => [['bingbot: nofollow, noindex'], 'success'];
        yield 'another bot after a general directive' => [['nofollow, bingbot: noindex'], 'warning'];
        yield 'date value with a comma' => [['unavailable_after: Wednesday, 25-Jun-10 15:00:00 PST'], 'success'];
    }

    /**
     * @param list<string> $values
     */
    #[DataProvider('headerProvider')]
    public function testRobotsRuleReadsTheXRobotsTagHeader(array $values, string $status): void
    {
        $outcome = $this->runRule(new RobotsMetaRule(), '<p>x</p>', headers: ['x-robots-tag' => $values]);

        self::assertSame($status, $outcome->status->value, $outcome->message);
    }

    public function testMixedContentWarnsWhenHttpsRedirectsToHttp(): void
    {
        $page = new PageContext(
            'http://example.com',
            (new XPathFactory())->create('<p>x</p>'),
            requestedUrl: 'https://example.com',
        );

        $outcome = (new MixedContentRule())->check($page);

        self::assertSame('warning', $outcome->status->value);
        self::assertStringContainsString('redirects to plain HTTP', $outcome->message);
    }

    public function testFetcherReportsTheFinalUrlAndItsHeadersOnly(): void
    {
        $page = (new PageFetcherFactory())->create(new ByteSize(1_000_000))
            ->fetch(self::$server->url('/redirect-to-noindex'));

        self::assertSame(self::$server->url('/noindex-header'), $page->url);
        self::assertSame(['noindex'], $page->headers['x-robots-tag']);
    }

    public function testAUrlWithoutARedirectIsKeptAsTyped(): void
    {
        $url = self::$server->url('/ok');

        self::assertSame($url, (new PageFetcherFactory())->create(new ByteSize(1_000_000))->fetch($url)->url);
    }

    public function testAnalyzerReportsTheFinalUrlAndAppliesItsHeaders(): void
    {
        $report = (new Analyzer((new PageFetcherFactory())->create(new ByteSize(1_000_000))))
            ->addRule(new RobotsMetaRule())
            ->analyze(self::$server->url('/redirect-to-noindex'));

        self::assertSame(self::$server->url('/noindex-header'), $report->url);
        self::assertSame(self::$server->url('/redirect-to-noindex'), $report->requestedUrl);
        self::assertSame('error', $report->results[0]->status->value);
    }

    public function testViewsShowWhereARedirectStarted(): void
    {
        $report = new AuditReport('https://example.com/new', [], 'https://example.com/old');

        self::assertStringContainsString('Redirected from: https://example.com/old', (new ConsoleView())->render($report));
        self::assertStringContainsString('"requestedUrl":"https://example.com/old"', (new JsonView())->render($report));
    }

    public function testViewsStayTheSameWithoutARedirect(): void
    {
        $report = new AuditReport('https://example.com', [], 'https://example.com');

        self::assertStringNotContainsString('Redirected', (new ConsoleView())->render($report));
        self::assertStringNotContainsString('requestedUrl', (new JsonView())->render($report));
    }
}
