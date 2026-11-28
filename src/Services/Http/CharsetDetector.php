<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Http;

/**
 * Finds the charset a page declares: first in the HTTP Content-Type header,
 * then in a <meta> tag.
 */
final class CharsetDetector
{
    // How many leading bytes are scanned for a <meta charset> declaration.
    private const SNIFF_BYTES = 4096;

    private function __construct()
    {
    }

    /**
     * @return string|null the declared label, or null when nothing is declared
     */
    public static function detect(string $body, string $contentType = ''): ?string
    {
        return self::fromContentType($contentType) ?? self::fromMeta($body);
    }

    private static function fromContentType(string $contentType): ?string
    {
        if (preg_match('/charset\s*=\s*"?([^\s;"]+)/i', $contentType, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    private static function fromMeta(string $body): ?string
    {
        $head = substr($body, 0, self::SNIFF_BYTES);

        // Covers both <meta charset="x"> and <meta http-equiv="Content-Type" content="...; charset=x">.
        if (preg_match('/<meta[^>]+charset\s*=\s*["\']?\s*([a-zA-Z0-9_:.\-]+)/i', $head, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }
}
