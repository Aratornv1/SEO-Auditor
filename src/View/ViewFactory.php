<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\View;

use Aratornv1\SeoChecker\Interfaces\ViewInterface;
use Aratornv1\SeoChecker\Models\CliOptions;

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
        return $options->isJson()
            ? new JsonView()
            : new ConsoleView($options->useEmoji, $options->useColor && $colorAllowed);
    }
}
