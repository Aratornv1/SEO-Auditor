<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Parsing;

use DOMXPath;

final class RobotsDirectiveReader
{
    private const META_NAMES = ['robots', 'googlebot'];
    private const DIRECTIVES_WITH_VALUE = [
        'unavailable_after',
        'max-snippet',
        'max-image-preview',
        'max-video-preview',
    ];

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
                array_push($directives, ...$this->split($content));
            }
        }

        return $directives;
    }

    /**
     * @param list<string> $values values of the X-Robots-Tag header
     *
     * @return list<string>
     */
    public function readHeaderValues(array $values): array
    {
        $directives = [];

        foreach ($values as $value) {
            array_push($directives, ...$this->applicableHeaderDirectives($value));
        }

        return $directives;
    }

    /**
     * @return list<string>
     */
    private function applicableHeaderDirectives(string $value): array
    {
        $directives = [];
        $applies = true;

        foreach ($this->split($value) as $directive) {
            if (
                preg_match('/^([^\s:]+)\s*:\s*(.*)$/s', $directive, $matches) === 1
                && !in_array($matches[1], self::DIRECTIVES_WITH_VALUE, true)
            ) {
                $applies = in_array($matches[1], self::META_NAMES, true);
                $directive = $matches[2];
            }

            if ($applies && $directive !== '') {
                $directives[] = $directive;
            }
        }

        return $directives;
    }

    /**
     * @return list<string>
     */
    private function split(string $content): array
    {
        return array_values(array_filter(
            array_map(trim(...), explode(',', strtolower($content))),
            static fn (string $directive): bool => $directive !== '',
        ));
    }
}
