<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Support;

use DOMElement;
use DOMNode;
use DOMXPath;

final class XPathHelper
{
    private const UPPER = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    private const LOWER = 'abcdefghijklmnopqrstuvwxyz';

    private function __construct()
    {
    }

    /**
     * @return list<DOMElement>
     */
    public static function elements(DOMXPath $xpath, string $expression): array
    {
        return self::nodes($xpath, $expression, DOMElement::class);
    }

    /**
     * @template T of DOMNode
     *
     * @param class-string<T> $type
     *
     * @return list<T>
     */
    public static function nodes(DOMXPath $xpath, string $expression, string $type): array
    {
        $found = $xpath->query($expression);
        if ($found === false) {
            return [];
        }

        $nodes = [];
        foreach ($found as $node) {
            if ($node instanceof $type) {
                $nodes[] = $node;
            }
        }

        return $nodes;
    }

    public static function lowercaseExpression(string $expression): string
    {
        return sprintf("translate(%s, '%s', '%s')", $expression, self::UPPER, self::LOWER);
    }

    public static function hasTokenExpression(string $attribute, string $token): string
    {
        return sprintf(
            "contains(concat(' ', normalize-space(%s), ' '), ' %s ')",
            self::lowercaseExpression($attribute),
            $token,
        );
    }

    public static function countNodes(DOMXPath $xpath, string $expression): int
    {
        $value = $xpath->evaluate('count(' . $expression . ')');

        return is_float($value) || is_int($value) ? (int) $value : 0;
    }

    public static function stringValue(DOMXPath $xpath, string $expression, ?DOMNode $context = null): string
    {
        $value = $xpath->evaluate('string(' . $expression . ')', $context);

        return is_string($value) ? $value : '';
    }
}
