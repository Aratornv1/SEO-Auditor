<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Support;

use DOMNode;
use DOMXPath;

final class XPathHelper
{
    private const UPPER = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    private const LOWER = 'abcdefghijklmnopqrstuvwxyz';

    private function __construct()
    {
    }

    public static function lowercaseExpression(string $expression): string
    {
        return sprintf("translate(%s, '%s', '%s')", $expression, self::UPPER, self::LOWER);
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
