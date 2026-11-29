<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Exception;

use RuntimeException;

final class UsageException extends RuntimeException
{
    public function __construct(string $message = '', public readonly bool $showUsage = false)
    {
        parent::__construct($message);
    }
}
