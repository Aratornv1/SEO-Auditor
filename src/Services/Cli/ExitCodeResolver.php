<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Cli;

use Aratornv1\SeoChecker\Models\ExitCode;
use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Models\StatusSummary;

final class ExitCodeResolver
{
    /**
     * @param list<Outcome> $results
     */
    public function resolve(array $results, bool $strict): ExitCode
    {
        $summary = StatusSummary::fromResults($results);
        $failed = $summary->error > 0 || ($strict && $summary->warning > 0);

        return $failed ? ExitCode::Issues : ExitCode::Ok;
    }
}
