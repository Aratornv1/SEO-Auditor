<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Support;

final class Text
{
    private const MAX_QUOTED_WIDTH = 120;

    private function __construct()
    {
    }

    public static function shorten(string $text): string
    {
        return mb_strimwidth($text, 0, self::MAX_QUOTED_WIDTH, '…', 'UTF-8');
    }

    public static function normalize(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * @param list<string> $texts
     *
     * @return list<string> the normalized texts that are not empty
     */
    public static function nonEmpty(array $texts): array
    {
        return array_values(array_filter(
            array_map(self::normalize(...), $texts),
            static fn (string $text): bool => $text !== '',
        ));
    }

    public static function length(string $text): int
    {
        return mb_strlen($text);
    }

    public static function plural(int $number, string $one, string $many): string
    {
        return abs($number) === 1 ? $one : $many;
    }

    public static function formatCharacterCount(int $count): string
    {
        return $count . ' ' . self::plural($count, 'character', 'characters');
    }
}
