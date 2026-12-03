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

final class CliRunnerTest extends TestCase
{
    private const USAGE = 'Usage: seo-check (test stub)';

    public function testHelpPrintsUsageAndSucceeds(): void
    {
        [$code, $out] = $this->runCli(['--help']);

        self::assertSame(ExitCode::Ok->value, $code);
        self::assertSame(self::USAGE, $out);
    }

    public function testNoUrlPrintsUsageAndFails(): void
    {
        [$code, $out] = $this->runCli([]);

        self::assertSame(ExitCode::Usage->value, $code);
        self::assertStringContainsString('Usage: seo-check', $out);
    }

    public function testUnknownOptionIsReportedOnStderr(): void
    {
        [$code, $out, $err] = $this->runCli(['--bogus', 'example.com']);

        self::assertSame(ExitCode::Usage->value, $code);
        self::assertStringContainsString('Unknown option: --bogus', $err);
        self::assertStringContainsString('Usage: seo-check', $out);
    }

    public function testArgumentErrorsAreJsonWhenJsonIsRequested(): void
    {
        foreach ([['--format=json', '--bogus', 'a.com'], ['--max-size=999', '--format', 'json', 'a.com']] as $args) {
            [$code, $out, $err] = $this->runCli($args);

            self::assertSame(ExitCode::Usage->value, $code);
            self::assertSame('', $err);
            $decoded = json_decode($out, true);
            self::assertIsArray($decoded);
            self::assertSame(['url', 'error'], array_keys($decoded));
        }
    }

    public function testMissingUrlIsReportedAsJson(): void
    {
        [$code, $out] = $this->runCli(['--format=json']);

        self::assertSame(ExitCode::Usage->value, $code);
        self::assertSame(['url' => '', 'error' => 'No URL to check.'], json_decode($out, true));
    }

    public function testSchemeIsAddedToUrlsWithoutOne(): void
    {
        $provider = $this->provider(['https://example.com' => $this->fixture('good.html')]);

        [$code] = $this->runCli(['--no-emoji', 'example.com'], $provider);

        self::assertSame(ExitCode::Ok->value, $code);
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

        self::assertSame(ExitCode::Issues->value, $code);
        self::assertStringContainsString('[FAIL]', $out);
    }

    public function testStrictModeTurnsWarningsIntoExitCodeOne(): void
    {
        $page = (string) preg_replace('/\s*<meta name="description"[^>]*>/', '', $this->fixture('good.html'));

        [$normal] = $this->runCli(['example.com'], $this->provider(['https://example.com' => $page]));
        [$strict] = $this->runCli(['--strict', 'example.com'], $this->provider(['https://example.com' => $page]));

        self::assertSame(ExitCode::Ok->value, $normal);
        self::assertSame(ExitCode::Issues->value, $strict);
    }

    public function testStrictModeStillPassesACleanPage(): void
    {
        $provider = $this->provider(['https://example.com' => $this->fixture('good.html')]);

        [$code] = $this->runCli(['--strict', 'example.com'], $provider);

        self::assertSame(ExitCode::Ok->value, $code);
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
        self::assertSame(ExitCode::Ok->value, $code);
    }

    public function testSecondUrlIsAUsageError(): void
    {
        $provider = $this->provider([]);

        [$code, , $err] = $this->runCli(['a.test', 'b.test'], $provider);

        self::assertSame(ExitCode::Usage->value, $code);
        self::assertStringContainsString('Only one URL', $err);
        self::assertSame([], $provider->requested, 'Nothing is fetched when the arguments are invalid.');
    }

    public function testFailedDownloadIsReportedOnStderrInTextMode(): void
    {
        [$code, $out, $err] = $this->runCli(['missing.test']);

        self::assertSame(ExitCode::Usage->value, $code);
        self::assertSame('', $out);
        self::assertStringContainsString('missing.test', $err);
    }

    public function testJsonFormatPrintsOneObjectWithAllResults(): void
    {
        $provider = $this->provider(['https://example.com' => $this->fixture('good.html')]);

        [$code, $out, $err] = $this->runCli(['--format=json', 'example.com'], $provider);
        $data = $this->decodeReport($out);

        self::assertSame(ExitCode::Ok->value, $code);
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

        self::assertSame(ExitCode::Issues->value, $code);
        self::assertContains('error', $statuses);
    }

    public function testJsonFormatReportsFailedDownloadAsJsonLine(): void
    {
        [$code, $out, $err] = $this->runCli(['--format=json', 'missing.test']);
        $data = $this->decodeError($out);

        self::assertSame(ExitCode::Usage->value, $code);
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

        self::assertSame(ExitCode::Usage->value, $code);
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

        self::assertSame(ExitCode::Internal->value, $code);
        self::assertSame('', $out);
        self::assertSame('Unexpected error: boom' . PHP_EOL, $err);
    }

    public function testUnexpectedErrorIsAJsonLineInJsonMode(): void
    {
        [$code, $out, $err] = $this->runCli(['--format=json', 'example.com'], null, $this->failingFactory());

        self::assertSame(ExitCode::Internal->value, $code);
        self::assertSame('', $err);
        self::assertSame(
            ['url' => 'https://example.com', 'error' => 'Unexpected error: boom'],
            $this->decodeError($out),
        );
    }

    public function testUnexpectedErrorOutsideTheAuditExitsWithCodeThree(): void
    {
        $out = $this->closedStream();
        $err = $this->memoryStream();

        $code = (new Cli(self::USAGE, null, $out, $err))->run(['--help']);

        self::assertSame(ExitCode::Internal->value, $code);
        self::assertStringStartsWith('Unexpected error: ', $this->contentsOf($err));
    }

    public function testErrorWhileReportingAFailureExitsWithCodeThree(): void
    {
        $out = $this->closedStream();
        $err = $this->memoryStream();
        $provider = $this->provider([]);
        $factory = static fn (ByteSize $maxSize): HtmlProviderInterface => $provider;

        $code = (new Cli(self::USAGE, $factory, $out, $err))->run(['--format=json', 'missing.test']);

        self::assertSame(ExitCode::Internal->value, $code);
        self::assertStringStartsWith('Unexpected error: ', $this->contentsOf($err));
    }

    /**
     * @return resource
     */
    private function memoryStream()
    {
        $stream = fopen('php://memory', 'w+');
        self::assertIsResource($stream);

        return $stream;
    }

    /**
     * @return resource
     */
    private function closedStream()
    {
        $stream = $this->memoryStream();
        fclose($stream);

        return $stream;
    }

    /**
     * @param resource $stream
     */
    private function contentsOf($stream): string
    {
        rewind($stream);

        return (string) stream_get_contents($stream);
    }

    /**
     * @return \Closure(ByteSize): HtmlProviderInterface
     */
    private function failingFactory(): \Closure
    {
        return static fn (ByteSize $maxSize): HtmlProviderInterface => throw new \Error('boom');
    }

    /**
     * @param list<string> $args
     *
     * @return array{int, string, string}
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
     * @param array<string, string> $pages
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
