<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Interfaces;

use Aratornv1\SeoChecker\Models\AuditReport;

interface ViewInterface
{
    public function render(AuditReport $report): string;

    public function renderError(string $url, string $message): string;
}
