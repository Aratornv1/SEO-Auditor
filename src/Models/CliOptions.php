<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Models;

final readonly class CliOptions
{
    public function __construct(
        public string $url,
        public ByteSize $maxSize,
        public OutputFormat $format = OutputFormat::Text,
        public bool $strict = false,
        public bool $withExtraRules = false,
        public bool $useEmoji = true,
        public bool $useColor = true,
        public bool $help = false,
    ) {
    }

    public function isJson(): bool
    {
        return $this->format === OutputFormat::Json;
    }
}
