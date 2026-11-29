<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Parsing;

use Aratornv1\SeoChecker\Services\Support\XPathHelper;
use DOMElement;
use DOMXPath;

final class CanonicalLinkFinder
{
    /**
     * @return list<string>
     */
    public function find(DOMXPath $xpath): array
    {
        $query = sprintf(
            "//head/link[contains(concat(' ', normalize-space(%s), ' '), ' canonical ')]",
            XPathHelper::lowercaseExpression('@rel'),
        );

        return array_map(
            static fn (DOMElement $link): string => trim($link->getAttribute('href')),
            XPathHelper::elements($xpath, $query),
        );
    }
}
