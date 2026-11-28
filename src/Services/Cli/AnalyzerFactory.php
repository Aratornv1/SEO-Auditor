<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Cli;

use Aratornv1\SeoChecker\Interfaces\HtmlProviderInterface;
use Aratornv1\SeoChecker\Services\Analyzer;
use Aratornv1\SeoChecker\Services\Rules\DefaultRules;
use Aratornv1\SeoChecker\Services\Rules\ExtraRules;

/**
 * Builds an Analyzer with the rule sets chosen on the command line.
 *
 * The Analyzer itself knows nothing about concrete rules. The standard set
 * lives in DefaultRules; add your own with $analyzer->addRule(new MyRule()).
 */
final class AnalyzerFactory
{
    public function create(HtmlProviderInterface $htmlProvider, bool $withExtraRules = false): Analyzer
    {
        $analyzer = new Analyzer($htmlProvider);

        $rules = $withExtraRules
            ? [...DefaultRules::create(), ...ExtraRules::create()]
            : DefaultRules::create();

        foreach ($rules as $rule) {
            $analyzer->addRule($rule);
        }

        return $analyzer;
    }
}
