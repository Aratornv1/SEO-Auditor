<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Tests;

use Aratornv1\SeoChecker\Interfaces\HtmlProviderInterface;
use Aratornv1\SeoChecker\Models\ByteSize;
use Aratornv1\SeoChecker\Models\ExitCode;
use Aratornv1\SeoChecker\Services\Cli\Cli;
use Aratornv1\SeoChecker\Tests\Support\StubHtmlProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Runs the Cli class in-process: a stub HTML provider and in-memory streams,
 * so there is no subprocess, no network and no local server.
 */
final class CliRunnerTest extends TestCase
{
    // The real help text lives in bin/seo-check and is checked by CliTest.
    private const USAGE = 'Usage: seo-check (test stub)';

    public function testHelpPrintsUsageAndSucceeds(): void
    {
        [$code, $out] = $this->runCli(['--help']);

        self::assertSame(ExitCode::OK, $code);
        self::assertSame(self::USAGE, $out);
    }

    public function testNoUrlPrintsUsageAndFails(): void
    {
        [$code, $out] = $this->runCli([]);

        self::assertSame(ExitCode::USAGE, $code);
        self::assertStringContainsString('Usage: seo-check', $out);
    }

    public function testUnknownOptionIsReportedOnStderr(): void
    {
        [$code, $out, $err] = $this->runCli(['--bogus', 'example.com']);

        self::assertSame(ExitCode::USAGE, $code);
        self::assertStringContainsString('Unknown option: --bogus', $err);
        self::assertStringContainsString('Usage: seo-check', $out);
    }

    public function testSchemeIsAddedToUrlsWithoutOne(): void
    {
        $provider = $this->provider(['https://example.com' => $this->fixture('good.html')]);

        [$code] = $this->runCli(['--no-emoji', 'example.com'], $provider);

        self::assertSame(ExitCode::OK, $code);
        self::assertSame(['https://example.com'], $provider->requested);
    }

    public function testMaxSizeIsPassedToTheProviderInBytes(): void
    {
        $limit = null;
        $provider = $this->provider(['https://example.com' => $this->fixture('good.html')]);
        $factory = static function (ByteSize $maxSize) use (&$limit, $provider): HtmlProviderInterface {
            $limit = $maxSize->bytes;

            return $provider;
        };

        $this->runCli(['--max-size=0.5', 'example.com'], null, $factory);

        self::assertSame(524288, $limit);
    }

    public function testErrorsInRulesGiveExitCodeOne(): void
    {
        $provider = $this->provider(['https://example.com' => $this->fixture('bad.html')]);

        [$code, $out] = $this->runCli(['--no-emoji', 'example.com'], $provider);

        self::assertSame(ExitCode::ISSUES, $code);
        self::assertStringContainsString('[FAIL]', $out);
    }

    public function testStrictModeTurnsWarningsIntoExitCodeOne(): void
    {
        // The reference page without its meta description: one warning, no errors.
        $page = (string) preg_replace('/\s*<meta name="description"[^>]*>/', '', $this->fixture('good.html'));

        [$normal] = $this->runCli(['example.com'], $this->provider(['https://example.com' => $page]));
        [$strict] = $this->runCli(['--strict', 'example.com'], $this->provider(['https://example.com' => $page]));

        self::assertSame(ExitCode::OK, $normal);
        self::assertSame(ExitCode::ISSUES, $strict);
    }

    public function testStrictModeStillPassesACleanPage(): void
    {
        $provider = $this->provider(['https://example.com' => $this->fixture('good.html')]);

        [$code] = $this->runCli(['--strict', 'example.com'], $provider);

        self::assertSame(ExitCode::OK, $code);
    }

    public function testExtraRulesAreOnlyRunWhenAsked(): void
    {
        $page = $this->fixture('good.html');

        [, $default] = $this->runCli(['--format=json', 'example.com'], $this->provider(['https://example.com' => $page]));
        [$code, $extra] = $this->runCli(
            ['--format=json', '--extra-rules', 'example.com'],
            $this->provider(['https://example.com' => $page]),
        );
        $extraRules = array_column($this->decodeReport($extra)['results'], 'rule');

        self::assertCount(10, $this->decodeReport($default)['results']);
        self::assertCount(12, $extraRules);
        self::assertSame(['Mixed content', 'Word count'], array_slice($extraRules, 10));
        // The short reference page only gets a "too little text" warning, so the exit code stays 0.
        self::assertSame(ExitCode::OK, $code);
    }

    public function testSecondUrlIsAUsageError(): void
    {
        $provider = $this->provider([]);

        [$code, , $err] = $this->runCli(['a.test', 'b.test'], $provider);

        self::assertSame(ExitCode::USAGE, $code);
        self::assertStringContainsString('Only one URL', $err);
        self::assertSame([], $provider->requested, 'Nothing is fetched when the arguments are invalid.');
    }

    public function testFailedDownloadIsReportedOnStderrInTextMode(): void
    {
        [$code, $out, $err] = $this->runCli(['missing.test']);

        self::assertSame(ExitCode::USAGE, $code);
        self::assertSame('', $out);
        self::assertStringContainsString('missing.test', $err);
    }

    public function testJsonFormatPrintsOneObjectWithAllResults(): void
    {
        $provider = $this->provider(['https://example.com' => $this->fixture('good.html')]);

        [$code, $out, $err] = $this->runCli(['--format=json', 'example.com'], $provider);
        $data = $this->decodeReport($out);

        self::assertSame(ExitCode::OK, $code);
        self::assertSame('', $err);
        self::assertSame('https://example.com', $data['url']);
        self::assertCount(10, $data['results']);
        self::assertSame(['rule', 'status', 'message'], array_keys($data['results'][0]));
        self::assertSame('Title', $data['results'][0]['rule']);
    }

    public function testJsonFormatKeepsExitCodeOneForRuleErrors(): void
    {
        $provider = $this->provider(['https://example.com' => $this->fixture('bad.html')]);

        [$code, $out] = $this->runCli(['--format', 'json', 'example.com'], $provider);
        $statuses = array_column($this->decodeReport($out)['results'], 'status');

        self::assertSame(ExitCode::ISSUES, $code);
        self::assertContains('error', $statuses);
    }

    public function testJsonFormatReportsFailedDownloadAsJsonLine(): void
    {
        [$code, $out, $err] = $this->runCli(['--format=json', 'missing.test']);
        $data = $this->decodeError($out);

        self::assertSame(ExitCode::USAGE, $code);
        self::assertSame('', $err, 'stdout carries the error, stderr stays empty.');
        self::assertSame('https://missing.test', $data['url']);
        self::assertStringContainsString('missing.test', $data['error']);
    }

    /**
     * @return iterable<string, array{list<string>, string}>
     */
    public static function invalidFormatProvider(): iterable
    {
        yield 'unknown value' => [['--format=xml', 'example.com'], 'Invalid --format value "xml"'];
        yield 'missing value' => [['example.com', '--format'], 'Missing value for --format'];
        yield 'next option is not a value' => [['--format', '--no-emoji', 'example.com'], 'Missing value for --format'];
    }

    /**
     * @param list<string> $args
     */
    #[DataProvider('invalidFormatProvider')]
    public function testInvalidFormatIsAUsageError(array $args, string $message): void
    {
        [$code, , $err] = $this->runCli($args);

        self::assertSame(ExitCode::USAGE, $code);
        self::assertStringContainsString($message, $err);
    }

    public function testColorIsOnlyUsedWhenTheTerminalAllowsIt(): void
    {
        $page = $this->fixture('good.html');

        [, $plain] = $this->runCli(['example.com'], $this->provider(['https://example.com' => $page]), null, false);
        [, $colored] = $this->runCli(['example.com'], $this->provider(['https://example.com' => $page]), null, true);
        $withFlag = $this->provider(['https://example.com' => $page]);
        [, $disabled] = $this->runCli(['--no-color', 'example.com'], $withFlag, null, true);

        self::assertStringNotContainsString("\033[", $plain);
        self::assertStringContainsString("\033[", $colored);
        self::assertStringNotContainsString("\033[", $disabled);
    }

    public function testUnexpectedErrorIsReportedOnStderrInTextMode(): void
    {
        [$code, $out, $err] = $this->runCli(['example.com'], null, $this->failingFactory());

        self::assertSame(ExitCode::INTERNAL, $code);
        self::assertSame('', $out);
        self::assertSame('Unexpected error: boom' . PHP_EOL, $err);
    }

    public function testUnexpectedErrorIsAJsonLineInJsonMode(): void
    {
        [$code, $out, $err] = $this->runCli(['--format=json', 'example.com'], null, $this->failingFactory());

        self::assertSame(ExitCode::INTERNAL, $code);
        self::assertSame('', $err);
        self::assertSame(
            ['url' => 'https://example.com', 'error' => 'Unexpected error: boom'],
            $this->decodeError($out),
        );
    }

    /**
     * @return \Closure(ByteSize): HtmlProviderInterface
     */
    private function failingFactory(): \Closure
    {
        // An Error, not an Exception: the catch-all must cover both.
        return static fn (ByteSize $maxSize): HtmlProviderInterface => throw new \Error('boom');
    }

    /**
     * @param list<string> $args
     *
     * @return array{int, string, string} exit code, stdout, stderr
     */
    private function runCli(
        array $args,
        ?StubHtmlProvider $provider = null,
        ?\Closure $factory = null,
        bool $colorAllowed = false,
    ): array {
        $out = fopen('php://memory', 'w+');
        $err = fopen('php://memory', 'w+');
        self::assertIsResource($out);
        self::assertIsResource($err);

        $provider ??= $this->provider([]);
        $factory ??= static fn (ByteSize $maxSize): HtmlProviderInterface => $provider;

        $code = (new Cli(self::USAGE, $factory, $out, $err, $colorAllowed))->run($args);

        rewind($out);
        rewind($err);

        return [$code, (string) stream_get_contents($out), (string) stream_get_contents($err)];
    }

    private function fixture(string $name): string
    {
        return (string) file_get_contents(__DIR__ . '/Fixtures/' . $name);
    }

    /**
     * @param array<string, string> $pages URL => HTML
     */
    private function provider(array $pages): StubHtmlProvider
    {
        return new StubHtmlProvider($pages);
    }

    /**
     * @return array{url: string, results: list<array{rule: string, status: string, message: string}>}
     */
    private function decodeReport(string $json): array
    {
        $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        self::assertArrayHasKey('results', $data);

        /** @var array{url: string, results: list<array{rule: string, status: string, message: string}>} $data */
        return $data;
    }

    /**
     * @return array{url: string, error: string}
     */
    private function decodeError(string $json): array
    {
        $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        self::assertArrayNotHasKey('results', $data);

        /** @var array{url: string, error: string} $data */
        return $data;
    }
}
