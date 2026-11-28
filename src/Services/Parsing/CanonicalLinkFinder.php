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

        $nodes = $xpath->query($query);
        if ($nodes === false) {
            return [];
        }

        $links = [];
        foreach ($nodes as $node) {
            if ($node instanceof DOMElement) {
                $links[] = trim($node->getAttribute('href'));
            }
        }

        return $links;
    }
}
