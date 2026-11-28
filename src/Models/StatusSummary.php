<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Models;

/**
 * How many results have each status.
 */
final readonly class StatusSummary
{
    public function __construct(
        public int $success,
        public int $warning,
        public int $error,
    ) {
    }
}
