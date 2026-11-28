<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Parsing;

use DOMXPath;

final class RobotsDirectiveReader
{
    private const META_NAMES = ['robots', 'googlebot'];

    public function __construct(
        private readonly MetaTagReader $meta = new MetaTagReader(),
    ) {
    }

    /**
     * @return list<string>
     */
    public function read(DOMXPath $xpath): array
    {
        $directives = [];

        foreach (self::META_NAMES as $name) {
            foreach ($this->meta->contentsByName($xpath, $name) as $content) {
                foreach (explode(',', strtolower($content)) as $directive) {
                    $directive = trim($directive);
                    if ($directive !== '') {
                        $directives[] = $directive;
                    }
                }
            }
        }

        return $directives;
    }
}
