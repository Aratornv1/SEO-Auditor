<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Support;

final class Text
{
    public const BIDI_CONTROLS = '\x{061C}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}';

    private const MAX_QUOTED_WIDTH = 120;

    private function __construct()
    {
    }

    public static function printable(string $text): string
    {
        return (string) preg_replace('/[\p{Cc}' . self::BIDI_CONTROLS . ']+/u', ' ', mb_scrub($text, 'UTF-8'));
    }

    public static function shorten(string $text): string
    {
        return mb_strimwidth($text, 0, self::MAX_QUOTED_WIDTH, '…', 'UTF-8');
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
