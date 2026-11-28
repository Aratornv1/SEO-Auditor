<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Http;

final class HttpHeaders
{
    private function __construct()
    {
    }

    /**
     * @param list<string> $lines
     *
     * @return list<string>
     */
    public static function finalResponse(array $lines): array
    {
        $start = 0;

        foreach ($lines as $index => $line) {
            if (preg_match('#^HTTP/\S+\s#', $line) === 1) {
                $start = $index;
            }
        }

        return array_slice($lines, $start);
    }

    /**
     * @param list<string> $lines
     */
    public static function statusCode(array $lines): int
    {
        foreach (self::finalResponse($lines) as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $matches) === 1) {
                return (int) $matches[1];
            }
        }

        return 0;
    }

    /**
     * @param list<string> $lines
     */
    public static function value(array $lines, string $name): string
    {
        $prefix = strtolower($name) . ':';
        $value = '';

        foreach (self::finalResponse($lines) as $line) {
            if (str_starts_with(strtolower($line), $prefix)) {
                $value = trim(substr($line, strlen($prefix)));
            }
        }

        return $value;
    }
}
