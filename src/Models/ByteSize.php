<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Models;

use InvalidArgumentException;

final readonly class ByteSize
{
    private const BYTES_IN_MEGABYTE = 1_048_576;
    private const DEFAULT_BYTES = 2 * self::BYTES_IN_MEGABYTE;

    public function __construct(public int $bytes)
    {
        if ($bytes < 1) {
            throw new InvalidArgumentException(sprintf('A size must be at least 1 byte, got %d.', $bytes));
        }
    }

    public static function default(): self
    {
        return new self(self::DEFAULT_BYTES);
    }

    public static function fromMegabytes(float $megabytes): self
    {
        if ($megabytes <= 0) {
            throw new InvalidArgumentException('A size in megabytes must be positive.');
        }

        return new self(max(1, (int) round($megabytes * self::BYTES_IN_MEGABYTE)));
    }

    public function megabytes(): float
    {
        return $this->bytes / self::BYTES_IN_MEGABYTE;
    }

    public function isExceededBy(int $bytes): bool
    {
        return $bytes > $this->bytes;
    }
}
