<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Models;

enum OutputFormat: string
{
    case Text = 'text';
    case Json = 'json';
}
