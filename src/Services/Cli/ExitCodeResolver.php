<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Cli;

use Aratornv1\SeoChecker\Models\ExitCode;
use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Models\Status;

final class ExitCodeResolver
{
    /**
     * @param list<Outcome> $results
     */
    public function resolve(array $results, bool $strict): ExitCode
    {
        foreach ($results as $result) {
            if ($result->status === Status::Error || ($strict && $result->status === Status::Warning)) {
                return ExitCode::Issues;
            }
        }

        return ExitCode::Ok;
    }
}
