<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Validation;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Models\ByteSize;
use Closure;

final class DocumentLimitValidator
{
    public const MAX_MARKUP_CHARACTERS = 1_000_000;

    private const MAX_HTML_BYTES = 24 * 1024 * 1024;
    private const MEMORY_PER_HTML_BYTE = 3;

    /**
     * @param Closure(): ?int|null $freeMemory
     */
    public function __construct(
        private readonly ByteSize $maxHtmlSize = new ByteSize(self::MAX_HTML_BYTES),
        private readonly int $maxMarkupCharacters = self::MAX_MARKUP_CHARACTERS,
        private readonly ?Closure $freeMemory = null,
    ) {
    }

    /**
     * @throws FetchException
     */
    public function assertCanBeParsed(string $url, string $html): void
    {
        $bytes = strlen($html);

        if ($this->maxHtmlSize->isExceededBy($bytes)) {
            throw new FetchException(sprintf('The page at %s is too large to analyse', $url));
        }

        if (substr_count($html, '<') + substr_count($html, '=') > $this->maxMarkupCharacters) {
            throw new FetchException(sprintf('The page at %s has too much markup to analyse', $url));
        }

        $free = $this->freeMemory === null ? $this->remainingMemory() : ($this->freeMemory)();

        if ($free !== null && $bytes * self::MEMORY_PER_HTML_BYTE > $free) {
            throw new FetchException(sprintf('Not enough free memory to analyse the page at %s', $url));
        }
    }

    private function remainingMemory(): ?int
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        return $limit > 0 ? max(0, $limit - memory_get_usage(true)) : null;
    }
}
