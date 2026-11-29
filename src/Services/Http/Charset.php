<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Http;

use ValueError;

final class Charset
{
    private const WINDOWS_1252_LABELS = ['iso-8859-1', 'latin1', 'l1', 'us-ascii', 'ascii', 'iso_8859-1'];

    private function __construct()
    {
    }

    public static function toUtf8(string $body, string $contentType = ''): string
    {
        if (str_starts_with($body, "\xEF\xBB\xBF")) {
            return substr($body, 3);
        }

        if (str_starts_with($body, "\xFF\xFE")) {
            return self::convert(substr($body, 2), 'UTF-16LE') ?? $body;
        }

        if (str_starts_with($body, "\xFE\xFF")) {
            return self::convert(substr($body, 2), 'UTF-16BE') ?? $body;
        }

        $charset = CharsetDetector::detect($body, $contentType);

        if ($charset === null) {
            return self::convertUndeclared($body);
        }

        $normalized = strtolower($charset);

        if ($normalized === 'utf-8' || $normalized === 'utf8') {
            return $body;
        }

        if (in_array($normalized, self::WINDOWS_1252_LABELS, true)) {
            $charset = 'Windows-1252';
        }

        return self::convert($body, $charset) ?? $body;
    }

    private static function convertUndeclared(string $body): string
    {
        if (mb_check_encoding($body, 'UTF-8')) {
            return $body;
        }

        return self::convert($body, 'Windows-1252') ?? $body;
    }

    private static function convert(string $body, string $from): ?string
    {
        try {
            $converted = mb_convert_encoding($body, 'UTF-8', $from);

            return $converted === false ? null : $converted;
        } catch (ValueError) {
            return null;
        }
    }
}
