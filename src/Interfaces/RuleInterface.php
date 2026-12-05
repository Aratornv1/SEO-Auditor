<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Interfaces;

use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Models\PageContext;

interface RuleInterface
{
    public function getName(): string;

    public function check(PageContext $page): Outcome;
}
