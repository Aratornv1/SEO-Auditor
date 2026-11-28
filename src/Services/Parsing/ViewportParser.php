<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Parsing;

use Aratornv1\SeoChecker\Models\ViewportSettings;

/**
 * Parses the content of the viewport meta tag.
 */
final class ViewportParser
{
    /**
     * Parses "width=device-width, initial-scale=1".
     */
    public function parse(string $content): ViewportSettings
    {
        $directives = [];

        foreach (preg_split('/[,;]/', $content) ?: [] as $part) {
            $pair = explode('=', $part, 2);
            if (count($pair) === 2) {
                $directives[strtolower(trim($pair[0]))] = strtolower(trim($pair[1]));
            }
        }

        return new ViewportSettings($directives);
    }
}
