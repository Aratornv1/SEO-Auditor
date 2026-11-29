<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Cli;

use Aratornv1\SeoChecker\Exception\UsageException;
use Aratornv1\SeoChecker\Models\ByteSize;
use Aratornv1\SeoChecker\Models\OutputFormat;

final class ParsedArguments
{
    public OutputFormat $format = OutputFormat::Text;

    private ?string $url = null;

    /** @var array<string, true> */
    private array $flags = [];

    public function __construct(
        public ByteSize $maxSize,
    ) {
    }

    /**
     * @throws UsageException
     */
    public function addUrl(string $url): void
    {
        if ($this->url !== null) {
            throw new UsageException("Only one URL can be checked at a time (got: {$this->url} and {$url}).");
        }

        $this->url = $url;
    }

    public function url(): ?string
    {
        return $this->url;
    }

    public function enable(string $flag): void
    {
        $this->flags[$flag] = true;
    }

    public function isEnabled(string $flag): bool
    {
        return isset($this->flags[$flag]);
    }
}
