<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Validation;

use Aratornv1\SeoChecker\Exception\UsageException;

/**
 * Checks the values of command line options and converts them to usable types.
 */
final class OptionValidator
{
    // Upper bound for --max-size, in megabytes. Memory use grows roughly 30x
    // with the HTML size, so absurd values are rejected as a typo guard.
    public const MAX_SIZE_CEILING_MB = 100;

    public const FORMATS = ['text', 'json'];

    /**
     * @param string $value --max-size in megabytes, decimals allowed
     *
     * @return int the limit in bytes
     *
     * @throws UsageException
     */
    public function maxBytes(string $value): int
    {
        if ($value === '') {
            throw new UsageException('Missing value for --max-size: expected a number of megabytes.');
        }

        $megabytes = is_numeric($value) ? (float) $value : 0.0;

        if ($megabytes <= 0 || $megabytes > self::MAX_SIZE_CEILING_MB) {
            throw new UsageException(sprintf(
                'Invalid --max-size value "%s": expected a number of megabytes between 0 and %d.',
                $value,
                self::MAX_SIZE_CEILING_MB,
            ));
        }

        return max(1, (int) round($megabytes * 1048576));
    }

    /**
     * @throws UsageException
     */
    public function format(string $value): string
    {
        if ($value === '') {
            throw new UsageException('Missing value for --format: expected text or json.');
        }

        if (!in_array($value, self::FORMATS, true)) {
            throw new UsageException(sprintf('Invalid --format value "%s": expected text or json.', $value));
        }

        return $value;
    }
}
