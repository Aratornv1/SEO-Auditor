<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Http;

use ValueError;

final class Charset
{
    private const WINDOWS_1252_LABELS = ['iso-8859-1', 'latin1', 'l1', 'us-ascii', 'ascii', 'iso_8859-1'];

    private const TEXT_ENCODINGS = [
        'UTF-8', 'UTF-16', 'UTF-16BE', 'UTF-16LE', 'UTF-32', 'UTF-32BE', 'UTF-32LE', 'ASCII',
        'Windows-1251', 'Windows-1252', 'Windows-1254', 'CP850', 'CP866', 'KOI8-R', 'KOI8-U', 'ArmSCII-8',
        'ISO-8859-1', 'ISO-8859-2', 'ISO-8859-3', 'ISO-8859-4', 'ISO-8859-5', 'ISO-8859-6', 'ISO-8859-7',
        'ISO-8859-8', 'ISO-8859-9', 'ISO-8859-10', 'ISO-8859-13', 'ISO-8859-14', 'ISO-8859-15', 'ISO-8859-16',
        'SJIS', 'SJIS-win', 'CP932', 'EUC-JP', 'eucJP-win', 'CP51932', 'JIS', 'ISO-2022-JP', 'ISO-2022-KR',
        'EUC-KR', 'UHC', 'EUC-CN', 'CP936', 'GB18030', 'HZ', 'BIG-5', 'CP950', 'EUC-TW',
    ];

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

        if (!self::isTextEncoding($charset)) {
            return self::convertUndeclared($body);
        }

        return self::convert($body, $charset) ?? self::convertUndeclared($body);
    }

    private static function isTextEncoding(string $label): bool
    {
        foreach (self::TEXT_ENCODINGS as $encoding) {
            $names = [$encoding, (string) mb_preferred_mime_name($encoding), ...mb_encoding_aliases($encoding)];

            foreach ($names as $name) {
                if (strcasecmp($name, $label) === 0) {
                    return true;
                }
            }
        }

        return false;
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

            return $converted === false || ($converted === '' && $body !== '') ? null : $converted;
        } catch (ValueError) {
            return null;
        }
    }
}
