<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Cli;

use Aratornv1\SeoChecker\Models\ExitCode;
use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Models\Status;

/**
 * Decides which exit code the results of an audit deserve.
 */
final class ExitCodeResolver
{
    /**
     * @param list<Outcome> $results
     * @param bool         $strict  when true, warnings also count as issues
     */
    public function resolve(array $results, bool $strict): int
    {
        foreach ($results as $result) {
            if ($result->status === Status::Error || ($strict && $result->status === Status::Warning)) {
                return ExitCode::ISSUES;
            }
        }

        return ExitCode::OK;
    }
}
