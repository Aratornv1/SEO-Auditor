<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Parsing;

use Aratornv1\SeoChecker\Models\ViewportSettings;

final class ViewportParser
{
    public function parse(string $content): ViewportSettings
    {
        $directives = [];

        foreach (preg_split('/[,;]/', $content) ?: [] as $part) {
            $pair = explode('=', $part, 2);
            if (count($pair) === 2) {
                $directives[$pair[0]] = $pair[1];
            }
        }

        return new ViewportSettings($directives);
    }
}
