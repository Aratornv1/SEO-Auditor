<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Models;

enum Status: string
{
    case Success = 'success';
    case Warning = 'warning';
    case Error = 'error';
}
