<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Tests;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Interfaces\HtmlProviderInterface;
use Aratornv1\SeoChecker\Interfaces\RuleInterface;
use Aratornv1\SeoChecker\Models\FetchedPage;
use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Models\PageContext;
use Aratornv1\SeoChecker\Models\Status;
use Aratornv1\SeoChecker\Services\Analyzer;
use Aratornv1\SeoChecker\Services\Support\XPathHelper;
use Aratornv1\SeoChecker\Validation\DocumentLimitValidator;
use PHPUnit\Framework\TestCase;

final class AnalyzerTest extends TestCase
{
    public function testRunsAllRulesInRegistrationOrder(): void
    {
        $analyzer = (new Analyzer($this->providerReturning('<html><head><title>x</title></head></html>')))
            ->addRule($this->rule('First', Status::Success, 'ok'))
            ->addRule($this->rule('Second', Status::Warning, 'hmm'))
            ->addRule($this->rule('Third', Status::Error, 'bad'));

        $report = $analyzer->analyze('https://example.com');
        $results = $report->results;

        self::assertSame('https://example.com', $report->url);
        self::assertCount(3, $results);
        self::assertSame(['First', 'Second', 'Third'], array_map(static fn ($r) => $r->ruleName, $results));
        self::assertSame(Status::Success, $results[0]->status);
        self::assertSame(Status::Warning, $results[1]->status);
        self::assertSame(Status::Error, $results[2]->status);
        self::assertSame('hmm', $results[1]->message);
    }

    public function testRuleReceivesParsedDocument(): void
    {
        $rule = new class implements RuleInterface {
            public function getName(): string
            {
                return 'Probe';
            }

            public function check(PageContext $page): Outcome
            {
                return Outcome::success(XPathHelper::stringValue($page->xpath, '//head/title'));
            }
        };

        $results = (new Analyzer($this->providerReturning('<html><head><title>Hello</title></head></html>')))
            ->addRule($rule)
            ->analyze('https://example.com')->results;

        self::assertSame('Hello', $results[0]->message);
    }

    public function testExceptionInRuleBecomesErrorResult(): void
    {
        $broken = new class implements RuleInterface {
            public function getName(): string
            {
                return 'Broken';
            }

            public function check(PageContext $page): Outcome
            {
                throw new \RuntimeException('boom');
            }
        };

        $results = (new Analyzer($this->providerReturning('<html></html>')))
            ->addRule($broken)
            ->addRule($this->rule('Healthy', Status::Success, 'ok'))
            ->analyze('https://example.com')->results;

        self::assertSame(Status::Error, $results[0]->status);
        self::assertStringContainsString('boom', $results[0]->message);
        self::assertSame(Status::Success, $results[1]->status);
    }

    public function testExceptionInRuleNameBecomesErrorResultNamedAfterTheClass(): void
    {
        $nameless = new class implements RuleInterface {
            public function getName(): string
            {
                throw new \RuntimeException('no name');
            }

            public function check(PageContext $page): Outcome
            {
                return Outcome::success('never reached');
            }
        };

        $results = (new Analyzer($this->providerReturning('<html></html>')))
            ->addRule($nameless)
            ->addRule($this->rule('Healthy', Status::Success, 'ok'))
            ->analyze('https://example.com')->results;

        self::assertSame($nameless::class, $results[0]->ruleName);
        self::assertSame(Status::Error, $results[0]->status);
        self::assertStringContainsString('no name', $results[0]->message);
        self::assertSame(Status::Success, $results[1]->status);
    }

    public function testWrongReturnTypeBecomesErrorResult(): void
    {
        $wrong = new class implements RuleInterface {
            public function getName(): string
            {
                return 'Wrong';
            }

            public function check(PageContext $page): Outcome
            {
                return ['status' => 'success', 'message' => 'ok']; // @phpstan-ignore return.type (deliberate)
            }
        };

        $results = (new Analyzer($this->providerReturning('<html></html>')))
            ->addRule($wrong)
            ->addRule($this->rule('Healthy', Status::Success, 'ok'))
            ->analyze('https://example.com')->results;

        self::assertSame(Status::Error, $results[0]->status);
        self::assertSame(Status::Success, $results[1]->status);
    }

    public function testFetchFailureIsPropagated(): void
    {
        $provider = new class implements HtmlProviderInterface {
            public function fetch(string $url): FetchedPage
            {
                throw new FetchException('offline');
            }
        };

        $this->expectException(FetchException::class);

        (new Analyzer($provider))->analyze('https://example.com');
    }

    public function testALimitFailureAfterARedirectNamesBothAddressesShortened(): void
    {
        $provider = new class implements HtmlProviderInterface {
            public function fetch(string $url): FetchedPage
            {
                return new FetchedPage('https://example.com/' . str_repeat('a', 5_000), '<p></p>');
            }
        };

        try {
            (new Analyzer($provider, documentLimits: new DocumentLimitValidator(maxMarkupCharacters: 1)))
                ->analyze('https://example.com/old');
            self::fail('The markup limit must apply.');
        } catch (FetchException $exception) {
            self::assertLessThan(300, mb_strlen($exception->getMessage()));
            self::assertStringContainsString('too much markup', $exception->getMessage());
            self::assertStringContainsString('redirected from https://example.com/old', $exception->getMessage());
        }
    }

    private function providerReturning(string $html): HtmlProviderInterface
    {
        return new class ($html) implements HtmlProviderInterface {
            public function __construct(private readonly string $html)
            {
            }

            public function fetch(string $url): FetchedPage
            {
                return new FetchedPage($url, $this->html);
            }
        };
    }

    private function rule(string $name, Status $status, string $message): RuleInterface
    {
        return new class ($name, $status, $message) implements RuleInterface {
            public function __construct(
                private readonly string $name,
                private readonly Status $status,
                private readonly string $message,
            ) {
            }

            public function getName(): string
            {
                return $this->name;
            }

            public function check(PageContext $page): Outcome
            {
                return new Outcome($this->status, $this->message);
            }
        };
    }
}
