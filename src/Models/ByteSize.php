<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Models;

use InvalidArgumentException;

/**
 * A positive size, stored in bytes.
 */
final readonly class ByteSize
{
    private const BYTES_IN_MEGABYTE = 1_048_576;

    public function __construct(public int $bytes)
    {
        if ($bytes < 1) {
            throw new InvalidArgumentException(sprintf('A size must be at least 1 byte, got %d.', $bytes));
        }
    }

    public static function fromMegabytes(float $megabytes): self
    {
        if ($megabytes <= 0) {
            throw new InvalidArgumentException('A size in megabytes must be positive.');
        }

        // A tiny positive value still means one byte, not zero.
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
