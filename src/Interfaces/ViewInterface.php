<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Interfaces;

use Aratornv1\SeoChecker\Models\AuditReport;

/**
 * Responsible only for presenting the outcome of an audit. New output formats
 * (HTML, XML) are added as new implementations, without changing Analyzer.
 */
interface ViewInterface
{
    public function render(AuditReport $report): string;

    /**
     * Presents a page that could not be downloaded.
     */
    public function renderError(string $url, string $message): string;
}
