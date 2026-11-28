<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Cli;

use Aratornv1\SeoChecker\Interfaces\HtmlProviderInterface;
use Aratornv1\SeoChecker\Services\Analyzer;
use Aratornv1\SeoChecker\Services\Rules\DefaultRules;
use Aratornv1\SeoChecker\Services\Rules\ExtraRules;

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
