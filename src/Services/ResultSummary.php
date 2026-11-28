<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services;

use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Models\Status;

/**
 * Counts the results of an audit by status.
 */
final class ResultSummary
{
    /**
     * @param list<Outcome> $results
     *
     * @return array<string, int> keyed by the Status value; statuses without results are 0
     */
    public function countByStatus(array $results): array
    {
        $counts = [Status::Success->value => 0, Status::Warning->value => 0, Status::Error->value => 0];

        foreach ($results as $result) {
            $counts[$result->status->value]++;
        }

        return $counts;
    }
}
