<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Rules;

use Aratornv1\SeoChecker\Interfaces\RuleInterface;

final class ExtraRules
{
    private function __construct()
    {
    }

    /**
     * @return list<RuleInterface>
     */
    public static function create(): array
    {
        return [
            new MixedContentRule(),
            new WordCountRule(),
        ];
    }
}
