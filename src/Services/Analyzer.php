<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Interfaces\HtmlProviderInterface;
use Aratornv1\SeoChecker\Interfaces\RuleInterface;
use Aratornv1\SeoChecker\Models\AuditReport;
use Aratornv1\SeoChecker\Models\Outcome;
use DOMXPath;
use Throwable;

final class Analyzer
{
    /** @var list<RuleInterface> */
    private array $rules = [];

    public function __construct(
        private readonly HtmlProviderInterface $htmlProvider,
        private readonly XPathFactory $xpathFactory = new XPathFactory(),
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
        $xpath = $this->xpathFactory->create($this->htmlProvider->fetch($url));

        $results = [];
        foreach ($this->rules as $rule) {
            $results[] = $this->runRule($rule, $xpath);
        }

        return new AuditReport($url, $results);
    }

    private function runRule(RuleInterface $rule, DOMXPath $xpath): Outcome
    {
        $name = $rule::class;

        try {
            $name = $rule->getName();
            $outcome = $rule->check($xpath);
        } catch (Throwable $exception) {
            $outcome = Outcome::error('The rule failed with an error: ' . $exception->getMessage());
        }

        return $outcome->withRuleName($name);
    }
}
