<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Models;

final readonly class StatusSummary
{
    public function __construct(
        public int $success,
        public int $warning,
        public int $error,
    ) {
    }

    /**
     * @param list<Outcome> $results
     */
    public static function fromResults(array $results): self
    {
        $counts = [Status::Success->value => 0, Status::Warning->value => 0, Status::Error->value => 0];

        foreach ($results as $result) {
            $counts[$result->status->value]++;
        }

        return new self(
            success: $counts[Status::Success->value],
            warning: $counts[Status::Warning->value],
            error: $counts[Status::Error->value],
        );
    }
}
