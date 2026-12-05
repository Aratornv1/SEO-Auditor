<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\View;

use Aratornv1\SeoChecker\Interfaces\ViewInterface;
use Aratornv1\SeoChecker\Models\AuditReport;
use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Models\Status;
use Aratornv1\SeoChecker\Models\StatusSummary;
use Aratornv1\SeoChecker\Services\Support\OutputSanitizer;

final class ConsoleView implements ViewInterface
{
    private const COLOR_RESET = "\033[0m";

    public function __construct(
        private readonly bool $useEmoji = true,
        private readonly bool $useColor = false,
    ) {
    }

    public function render(AuditReport $report): string
    {
        $lines = [
            '',
            'SEO audit: ' . OutputSanitizer::printable($report->url),
            ...$this->redirectLines($report),
            '',
            ...$this->resultLines($report->results),
            '',
            $this->summaryLine($report->results),
            '',
        ];

        return implode(PHP_EOL, $lines);
    }

    /**
     * @return list<string>
     */
    private function redirectLines(AuditReport $report): array
    {
        return $report->wasRedirected()
            ? ['Redirected from: ' . OutputSanitizer::printable((string) $report->requestedUrl)]
            : [];
    }

    public function renderError(string $url, string $message): string
    {
        return OutputSanitizer::printable($message) . PHP_EOL;
    }

    /**
     * @param list<Outcome> $results
     *
     * @return list<string>
     */
    private function resultLines(array $results): array
    {
        $nameWidth = 0;
        foreach ($results as $result) {
            $nameWidth = max($nameWidth, mb_strlen(OutputSanitizer::printable($result->ruleName)));
        }

        $lines = [];
        foreach ($results as $result) {
            $lines[] = sprintf(
                ' %s %s  %s',
                $this->marker($result->status),
                $this->pad(OutputSanitizer::printable($result->ruleName), $nameWidth),
                OutputSanitizer::printable($result->message),
            );
        }

        return $lines;
    }

    /**
     * @param list<Outcome> $results
     */
    private function summaryLine(array $results): string
    {
        $counts = StatusSummary::fromResults($results);

        return sprintf(
            'Summary: %d %s · %d %s · %d %s',
            $counts->success,
            $this->summaryLabel(Status::Success),
            $counts->warning,
            $this->summaryLabel(Status::Warning),
            $counts->error,
            $this->summaryLabel(Status::Error),
        );
    }

    private function marker(Status $status): string
    {
        $marker = $this->useEmoji ? $this->icon($status) : $this->plainLabel($status);

        return $this->colorize($marker, $status);
    }

    private function summaryLabel(Status $status): string
    {
        return $this->useEmoji ? trim($this->icon($status)) : strtolower($status->value);
    }

    private function icon(Status $status): string
    {
        return match ($status) {
            Status::Success => '✅',
            Status::Warning => '⚠️ ',
            Status::Error => '❌',
        };
    }

    private function plainLabel(Status $status): string
    {
        return match ($status) {
            Status::Success => '[ OK ]',
            Status::Warning => '[WARN]',
            Status::Error => '[FAIL]',
        };
    }

    private function color(Status $status): string
    {
        return match ($status) {
            Status::Success => "\033[32m",
            Status::Warning => "\033[33m",
            Status::Error => "\033[31m",
        };
    }

    private function colorize(string $text, Status $status): string
    {
        if (!$this->useColor) {
            return $text;
        }

        return $this->color($status) . $text . self::COLOR_RESET;
    }

    private function pad(string $text, int $width): string
    {
        return $text . str_repeat(' ', max(0, $width - mb_strlen($text)));
    }
}
