<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Http;

final class CharsetDetector
{
    private const SNIFF_BYTES = 4096;

    private function __construct()
    {
    }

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

        if (preg_match('/<meta[^>]+charset\s*=\s*["\']?\s*([a-zA-Z0-9_:.\-]+)/i', $head, $matches) === 1) {
            return preg_match('/^utf-?(16|32)/i', $matches[1]) === 1 ? null : $matches[1];
        }

        return null;
    }
}
