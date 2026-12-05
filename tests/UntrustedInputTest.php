<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Tests;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Exception\UsageException;
use Aratornv1\SeoChecker\Interfaces\RuleInterface;
use Aratornv1\SeoChecker\Models\AuditReport;
use Aratornv1\SeoChecker\Models\HttpResponse;
use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Models\PageContext;
use Aratornv1\SeoChecker\Services\Cli\ArgumentParser;
use Aratornv1\SeoChecker\Services\Rules\CanonicalRule;
use Aratornv1\SeoChecker\Services\Rules\HtmlLangRule;
use Aratornv1\SeoChecker\Services\Rules\MixedContentRule;
use Aratornv1\SeoChecker\Services\XPathFactory;
use Aratornv1\SeoChecker\Validation\ResponseValidator;
use Aratornv1\SeoChecker\Validation\UrlValidator;
use Aratornv1\SeoChecker\View\ConsoleView;
use Aratornv1\SeoChecker\View\JsonView;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UntrustedInputTest extends TestCase
{
    private const HOSTILE = "a\n\x1B[31m\u{9B}2J\u{202E}\x7Fb Привіт";

    private const FORBIDDEN = '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F\x{80}-\x{9F}\x{061C}\x{200E}\x{200F}'
        . '\x{202A}-\x{202E}\x{2066}-\x{2069}]/u';

    public function testConsoleReportDropsControlCharacters(): void
    {
        $outcome = Outcome::warning(self::HOSTILE)->withRuleName('Rule');
        $output = (new ConsoleView(useEmoji: false))->render(new AuditReport(self::HOSTILE, [$outcome]));

        self::assertDoesNotMatchRegularExpression(self::FORBIDDEN, $output);
        self::assertStringContainsString('Rule  a [31m 2J b Привіт', $output);
        self::assertStringContainsString('SEO audit: a [31m 2J b Привіт', $output);
    }

    public function testConsoleErrorDropsControlCharacters(): void
    {
        $output = (new ConsoleView())->renderError('https://example.test', self::HOSTILE);

        self::assertSame('a [31m 2J b Привіт' . PHP_EOL, $output);
    }

    public function testJsonEscapesControlCharactersWithoutChangingTheData(): void
    {
        $output = (new JsonView())->renderError('https://example.test', self::HOSTILE);

        self::assertDoesNotMatchRegularExpression(self::FORBIDDEN, rtrim($output));
        self::assertSame(
            ['url' => 'https://example.test', 'error' => self::HOSTILE],
            json_decode($output, true, flags: JSON_THROW_ON_ERROR),
        );
    }

    /**
     * @return iterable<string, array{list<string>}>
     */
    public static function credentialArgumentProvider(): iterable
    {
        yield 'user and password' => [['https://admin:S3cretPass@example.test/']];
        yield 'user only' => [['https://S3cretPass@example.test/']];
        yield 'no scheme' => [['admin:S3cretPass@example.test']];
        yield 'one slash' => [['https:/admin:S3cretPass@example.test']];
        yield 'leading space' => [[' https://admin:S3cretPass@example.test']];
        yield 'second URL' => [['example.test', 'https://admin:S3cretPass@example.test']];
        yield 'option value' => [['--format=https://admin:S3cretPass@example.test']];
        yield 'unknown option' => [['--url=https://admin:S3cretPass@example.test']];
        yield 'after the separator' => [['--', 'https://admin:S3cretPass@example.test']];
    }

    /**
     * @param list<string> $args
     */
    #[DataProvider('credentialArgumentProvider')]
    public function testCredentialsAreRejectedWithoutBeingRepeated(array $args): void
    {
        try {
            (new ArgumentParser())->parse($args);
            self::fail('Credentials must be rejected.');
        } catch (UsageException $exception) {
            self::assertSame('Credentials in the URL are not supported.', $exception->getMessage());
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function atSignOutsideCredentialsProvider(): iterable
    {
        yield 'in the path' => ['https://example.test/@user'];
        yield 'in the query' => ['https://example.test?email=a@b.test'];
        yield 'in the fragment' => ['https://example.test#a@b'];
        yield 'without a scheme' => ['example.test/@user'];
    }

    #[DataProvider('atSignOutsideCredentialsProvider')]
    public function testAtSignOutsideCredentialsIsAllowed(string $url): void
    {
        self::assertStringContainsString('@', (new ArgumentParser())->parse([$url])->url);
    }

    public function testUrlValidatorRejectsCredentialsWithoutRepeatingThem(): void
    {
        $this->expectException(FetchException::class);
        $this->expectExceptionMessageMatches('/^Credentials in the URL are not supported\.$/');

        (new UrlValidator())->assertValid('ftp://admin:S3cretPass@example.test/');
    }

    /**
     * @return iterable<string, array{RuleInterface, string}>
     */
    public static function longValueProvider(): iterable
    {
        $long = str_repeat('я', 100_000);

        yield 'relative canonical' => [new CanonicalRule(), "<head><link rel='canonical' href='$long'></head>"];
        yield 'two canonical URLs' => [
            new CanonicalRule(),
            "<head><link rel='canonical' href='/$long'><link rel='canonical' href='/b$long'></head>",
        ];
        yield 'absolute canonical and og:url' => [
            new CanonicalRule(),
            "<head><link rel='canonical' href='https://a.test/$long'>"
            . "<meta property='og:url' content='https://b.test/$long'></head>",
        ];
        yield 'invalid lang' => [new HtmlLangRule(), "<html lang='$long'></html>"];
        yield 'insecure script' => [new MixedContentRule(), "<script src='http://a.test/$long'></script>"];
    }

    #[DataProvider('longValueProvider')]
    public function testValuesFromThePageAreShortened(RuleInterface $rule, string $html): void
    {
        $message = $rule->check(new PageContext('https://example.com', (new XPathFactory())->create($html)))->message;

        self::assertStringContainsString('…', $message);
        self::assertLessThan(400, mb_strlen($message));
    }

    public function testContentTypeFromTheServerIsShortened(): void
    {
        try {
            (new ResponseValidator())->assertValid(
                'https://example.test',
                new HttpResponse('x', 200, str_repeat('a', 100_000)),
            );
            self::fail('A non-HTML content type must be rejected.');
        } catch (FetchException $exception) {
            self::assertLessThan(300, mb_strlen($exception->getMessage()));
        }
    }
}
