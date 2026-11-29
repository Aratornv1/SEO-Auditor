<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Validation;

use Aratornv1\SeoChecker\Exception\UsageException;
use Aratornv1\SeoChecker\Models\ByteSize;
use Aratornv1\SeoChecker\Models\OutputFormat;

final class OptionValidator
{
    public const MAX_SIZE_CEILING_MB = 100;

    /**
     * @throws UsageException
     */
    public function maxSize(string $value): ByteSize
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

        return ByteSize::fromMegabytes($megabytes);
    }

    /**
     * @throws UsageException
     */
    public function format(string $value): OutputFormat
    {
        if ($value === '') {
            throw new UsageException('Missing value for --format: expected text or json.');
        }

        return OutputFormat::tryFrom($value)
            ?? throw new UsageException(sprintf('Invalid --format value "%s": expected text or json.', $value));
    }
}
