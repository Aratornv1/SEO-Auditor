<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Models;

/**
 * The parsed command line: what to audit and how to report it.
 */
final class CliOptions
{
    public function __construct(
        public readonly string $url,
        public readonly ByteSize $maxSize,
        public readonly OutputFormat $format = OutputFormat::Text,
        public readonly bool $strict = false,
        public readonly bool $withExtraRules = false,
        public readonly bool $useEmoji = true,
        public readonly bool $useColor = true,
        public readonly bool $help = false,
    ) {
    }

    public function isJson(): bool
    {
        return $this->format === OutputFormat::Json;
    }
}
