<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Models;

enum ExitCode: int
{
    case Ok = 0;
    case Issues = 1;
    case Usage = 2;
    case Internal = 3;
}
