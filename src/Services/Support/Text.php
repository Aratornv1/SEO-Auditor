<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Support;

final class Text
{
    private function __construct()
    {
    }

    public static function normalize(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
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
