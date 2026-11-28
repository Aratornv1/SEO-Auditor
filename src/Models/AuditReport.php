<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Models;

/**
 * The outcome of auditing one page.
 */
final readonly class AuditReport
{
    /**
     * @param list<Outcome> $results in the order the rules were registered
     */
    public function __construct(
        public string $url,
        public array $results,
    ) {
    }
}
