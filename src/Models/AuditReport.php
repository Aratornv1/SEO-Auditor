<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Models;

final readonly class AuditReport
{
    /**
     * @param list<Outcome> $results
     */
    public function __construct(
        public string $url,
        public array $results,
    ) {
    }
}
