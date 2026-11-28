<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Parsing;

use Aratornv1\SeoChecker\Services\Support\XPathHelper;
use DOMElement;
use DOMXPath;
use InvalidArgumentException;

final class MetaTagReader
{
    /**
     * @return list<string>
     */
    public function contentsByName(DOMXPath $xpath, string $name): array
    {
        return $this->read($xpath, 'name', $name);
    }

    /**
     * @return list<string>
     */
    public function contentsByProperty(DOMXPath $xpath, string $property): array
    {
        return $this->read($xpath, 'property', $property);
    }

    /**
     * @return list<string>
     */
    private function read(DOMXPath $xpath, string $attribute, string $key): array
    {
        if (preg_match('/^[a-z0-9:_-]+$/', $key) !== 1) {
            throw new InvalidArgumentException(sprintf('Unsupported meta key "%s".', $key));
        }

        $query = sprintf("//meta[%s = '%s']", XPathHelper::lowercaseExpression('@' . $attribute), $key);

        $nodes = $xpath->query($query);
        if ($nodes === false) {
            return [];
        }

        $contents = [];
        foreach ($nodes as $node) {
            if ($node instanceof DOMElement) {
                $contents[] = $node->getAttribute('content');
            }
        }

        return $contents;
    }
}
