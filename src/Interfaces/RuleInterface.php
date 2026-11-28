<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Interfaces;

use Aratornv1\SeoChecker\Models\Outcome;
use DOMXPath;

interface RuleInterface
{
    public function getName(): string;

    public function check(DOMXPath $xpath): Outcome;
}
