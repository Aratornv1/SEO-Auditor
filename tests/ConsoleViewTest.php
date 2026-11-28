<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Tests;

use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Models\Status;
use Aratornv1\SeoChecker\View\ConsoleView;
use PHPUnit\Framework\TestCase;

final class ConsoleViewTest extends TestCase
{
    public function testRendersPlainLabelsAndSummary(): void
    {
        $output = (new ConsoleView(useEmoji: false))->render('https://example.com', [
            new Outcome(Status::Success, 'fine', 'Title'),
            new Outcome(Status::Error, 'missing', 'H1'),
            new Outcome(Status::Warning, 'short', 'Meta description'),
        ]);

        self::assertStringContainsString('https://example.com', $output);
        self::assertStringContainsString('[ OK ] Title', $output);
        self::assertStringContainsString('[FAIL] H1', $output);
        self::assertStringContainsString('[WARN] Meta description', $output);
        self::assertStringContainsString('1 success · 1 warning · 1 error', $output);
    }

    public function testRendersEmoji(): void
    {
        $output = (new ConsoleView(useEmoji: true))->render('https://example.com', [
            new Outcome(Status::Success, 'fine', 'Title'),
        ]);

        self::assertStringContainsString('✅', $output);
    }

    public function testColorsAreOptIn(): void
    {
        $results = [new Outcome(Status::Error, 'missing', 'Title')];

        self::assertStringNotContainsString("\033[", (new ConsoleView(false, false))->render('u', $results));
        self::assertStringContainsString("\033[31m", (new ConsoleView(false, true))->render('u', $results));
    }
}
