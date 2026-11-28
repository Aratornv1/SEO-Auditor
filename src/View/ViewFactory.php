<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\View;

use Aratornv1\SeoChecker\Interfaces\ViewInterface;
use Aratornv1\SeoChecker\Models\CliOptions;
use Aratornv1\SeoChecker\Models\OutputFormat;

final class ViewFactory
{
    public function create(CliOptions $options, bool $colorAllowed): ViewInterface
    {
        return match ($options->format) {
            OutputFormat::Json => new JsonView(),
            OutputFormat::Text => new ConsoleView($options->useEmoji, $options->useColor && $colorAllowed),
        };
    }
}
