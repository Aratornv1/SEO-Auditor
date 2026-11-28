<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Parsing;

use Aratornv1\SeoChecker\Services\Support\XPathHelper;
use DOMElement;
use DOMXPath;

/**
 * Reads the addresses of the <link rel="canonical"> tags.
 */
final class CanonicalLinkFinder
{
    /**
     * rel may hold several tokens (rel="canonical alternate"), so match a token.
     * Only <head> is searched: search engines ignore a canonical link that
     * appears inside <body>, so it must not count here either.
     *
     * @return list<string> the trimmed href of every canonical link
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
