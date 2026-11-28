<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Interfaces\HtmlProviderInterface;
use Aratornv1\SeoChecker\Interfaces\RuleInterface;
use Aratornv1\SeoChecker\Models\Outcome;
use DOMXPath;
use Throwable;

/**
 * The audit engine (the Context in the Strategy pattern).
 *
 * It does not know any concrete rule and works only with RuleInterface.
 * A new rule is just a new class plus one addRule() call.
 */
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
     * @return list<Outcome> named outcomes in the order the rules were registered
     *
     * @throws FetchException when the page cannot be downloaded
     */
    public function analyze(string $url): array
    {
        $xpath = $this->xpathFactory->create($this->htmlProvider->fetch($url));

        $results = [];
        foreach ($this->rules as $rule) {
            $results[] = $this->runRule($rule, $xpath);
        }

        return $results;
    }

    /**
     * A failure in one rule must not break the whole audit, so an exception
     * is converted into an outcome with the "error" status.
     */
    private function runRule(RuleInterface $rule, DOMXPath $xpath): Outcome
    {
        // Used in the report when getName() itself fails.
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
