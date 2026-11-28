<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\View;

use Aratornv1\SeoChecker\Interfaces\ViewInterface;
use Aratornv1\SeoChecker\Models\CliOptions;
use Aratornv1\SeoChecker\Models\OutputFormat;

/**
 * Picks the view for the requested output format.
 */
final class ViewFactory
{
    /**
     * @param bool $colorAllowed false when not a terminal or NO_COLOR is set
     */
    public function create(CliOptions $options, bool $colorAllowed): ViewInterface
    {
        return match ($options->format) {
            OutputFormat::Json => new JsonView(),
            OutputFormat::Text => new ConsoleView($options->useEmoji, $options->useColor && $colorAllowed),
        };
    }
}
