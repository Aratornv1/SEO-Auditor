<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Rules;

use Aratornv1\SeoChecker\Interfaces\RuleInterface;
use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Models\PageContext;
use Aratornv1\SeoChecker\Services\Support\ExampleList;
use Aratornv1\SeoChecker\Services\Support\XPathHelper;

final class HeadingHierarchyRule implements RuleInterface
{
    private const MAX_EXAMPLES = 3;

    public function getName(): string
    {
        return 'Heading hierarchy';
    }

    public function check(PageContext $page): Outcome
    {
        $xpath = $page->xpath;

        $headings = XPathHelper::elements($xpath, '//h1 | //h2 | //h3 | //h4 | //h5 | //h6');

        if ($headings === []) {
            return Outcome::warning('The page has no headings (h1–h6)');
        }

        $skips = [];
        $previous = null;

        foreach ($headings as $heading) {
            $level = (int) substr($heading->nodeName, 1);

            if ($previous !== null && $level > $previous + 1) {
                $skips[] = sprintf('h%d → h%d', $previous, $level);
            }

            $previous = $level;
        }

        if ($skips === []) {
            return Outcome::success(sprintf('The heading hierarchy is consistent (headings: %d)', count($headings)));
        }

        return Outcome::warning('Skipped heading levels: ' . ExampleList::format($skips, self::MAX_EXAMPLES));
    }
}
