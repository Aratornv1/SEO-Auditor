<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services;

use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Models\Status;
use Aratornv1\SeoChecker\Models\StatusSummary;

/**
 * Counts the results of an audit by status.
 */
final class ResultSummary
{
    /**
     * @param list<Outcome> $results
     */
    public function countByStatus(array $results): StatusSummary
    {
        $counts = [Status::Success->value => 0, Status::Warning->value => 0, Status::Error->value => 0];

        foreach ($results as $result) {
            $counts[$result->status->value]++;
        }

        return new StatusSummary(
            success: $counts[Status::Success->value],
            warning: $counts[Status::Warning->value],
            error: $counts[Status::Error->value],
        );
    }
}
