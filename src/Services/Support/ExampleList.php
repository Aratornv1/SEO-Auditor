<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Support;

/**
 * Shortens a list of examples for a message: "a, b, c and 2 more".
 */
final class ExampleList
{
    private function __construct()
    {
    }

    /**
     * @param list<string> $items
     */
    public static function format(array $items, int $limit): string
    {
        $shown = implode(', ', array_slice($items, 0, $limit));
        $rest = count($items) - $limit;

        return $rest > 0 ? sprintf('%s and %d more', $shown, $rest) : $shown;
    }
}
