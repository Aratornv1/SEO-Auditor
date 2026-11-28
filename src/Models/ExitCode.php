<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Models;

/**
 * Exit codes of the command line tool.
 */
final class ExitCode
{
    public const OK = 0;
    public const ISSUES = 1;
    public const USAGE = 2;
    public const INTERNAL = 3;

    private function __construct()
    {
    }
}
