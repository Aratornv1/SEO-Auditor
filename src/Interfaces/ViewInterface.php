<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Interfaces;

use Aratornv1\SeoChecker\Models\Outcome;

/**
 * Responsible only for presenting the outcome of an audit. New output formats
 * (HTML, XML) are added as new implementations, without changing Analyzer.
 */
interface ViewInterface
{
    /**
     * @param list<Outcome> $results
     */
    public function render(string $url, array $results): string;

    /**
     * Presents a page that could not be downloaded.
     */
    public function renderError(string $url, string $message): string;
}
