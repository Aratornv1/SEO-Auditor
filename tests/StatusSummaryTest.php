<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Tests;

use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Models\StatusSummary;
use PHPUnit\Framework\TestCase;

final class StatusSummaryTest extends TestCase
{
    public function testCountsEveryStatus(): void
    {
        $summary = StatusSummary::fromResults([
            Outcome::success('a'),
            Outcome::error('b'),
            Outcome::error('c'),
        ]);

        self::assertSame(1, $summary->success);
        self::assertSame(0, $summary->warning);
        self::assertSame(2, $summary->error);
    }
}
