<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Support;

final class OutputSanitizer
{
    private const BIDI_CONTROLS = '\x{061C}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}';

    private function __construct()
    {
    }

    public static function printable(string $text): string
    {
        return (string) preg_replace('/[\p{Cc}' . self::BIDI_CONTROLS . ']+/u', ' ', mb_scrub($text, 'UTF-8'));
    }

    public static function escapeJsonControls(string $json): string
    {
        return (string) preg_replace_callback(
            '/[\x{7F}-\x{9F}' . self::BIDI_CONTROLS . ']/u',
            static fn (array $match): string => sprintf('\u%04x', mb_ord($match[0], 'UTF-8')),
            $json,
        );
    }
}
