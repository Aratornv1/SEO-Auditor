<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Parsing;

/**
 * Parses the content of the viewport meta tag.
 */
final class ViewportParser
{
    /**
     * Parses "width=device-width, initial-scale=1" into a lowercase map.
     *
     * @return array<string, string>
     */
    public function parse(string $content): array
    {
        $directives = [];

        foreach (preg_split('/[,;]/', $content) ?: [] as $part) {
            $pair = explode('=', $part, 2);
            if (count($pair) === 2) {
                $directives[strtolower(trim($pair[0]))] = strtolower(trim($pair[1]));
            }
        }

        return $directives;
    }
}
