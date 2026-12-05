<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Interfaces\HtmlProviderInterface;
use Aratornv1\SeoChecker\Interfaces\RuleInterface;
use Aratornv1\SeoChecker\Models\AuditReport;
use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Models\PageContext;
use Aratornv1\SeoChecker\Validation\DocumentLimitValidator;
use Throwable;

final class Analyzer
{
    /** @var list<RuleInterface> */
    private array $rules = [];

    public function __construct(
        private readonly HtmlProviderInterface $htmlProvider,
        private readonly XPathFactory $xpathFactory = new XPathFactory(),
        private readonly DocumentLimitValidator $documentLimits = new DocumentLimitValidator(),
    ) {
    }

    public function addRule(RuleInterface $rule): static
    {
        $this->rules[] = $rule;

        return $this;
    }

    /**
     * @throws FetchException
     */
    public function analyze(string $url): AuditReport
    {
        $fetched = $this->htmlProvider->fetch($url);

        try {
            $this->documentLimits->assertCanBeParsed($fetched->url, $fetched->html);
        } catch (FetchException $exception) {
            throw $exception->afterRedirect($url, $fetched->url);
        }

        $page = new PageContext($fetched->url, $this->xpathFactory->create($fetched->html), $fetched->headers, $url);

        $results = [];
        foreach ($this->rules as $rule) {
            $results[] = $this->runRule($rule, $page);
        }

        return new AuditReport($page->url, $results, $url);
    }

    private function runRule(RuleInterface $rule, PageContext $page): Outcome
    {
        $name = $rule::class;

        try {
            $name = $rule->getName();
            $outcome = $rule->check($page);
        } catch (Throwable $exception) {
            $outcome = Outcome::error('The rule failed with an error: ' . $exception->getMessage());
        }

        return $outcome->withRuleName($name);
    }
}
