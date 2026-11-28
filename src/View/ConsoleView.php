<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\View;

use Aratornv1\SeoChecker\Interfaces\ViewInterface;
use Aratornv1\SeoChecker\Models\AuditReport;
use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Models\Status;
use Aratornv1\SeoChecker\Services\ResultSummary;

/**
 * Renders the outcome of an audit as a readable terminal report.
 */
final class ConsoleView implements ViewInterface
{
    private const ICONS = [
        'success' => '✅',
        'warning' => '⚠️ ',
        'error' => '❌',
    ];

    // Plain-text fallback for terminals that cannot display emoji.
    private const PLAIN_LABELS = [
        'success' => '[ OK ]',
        'warning' => '[WARN]',
        'error' => '[FAIL]',
    ];

    private const COLORS = [
        'success' => "\033[32m",
        'warning' => "\033[33m",
        'error' => "\033[31m",
    ];

    private const COLOR_RESET = "\033[0m";

    public function __construct(
        private readonly bool $useEmoji = true,
        private readonly bool $useColor = false,
        private readonly ResultSummary $summary = new ResultSummary(),
    ) {
    }

    public function render(AuditReport $report): string
    {
        $lines = [
            '',
            'SEO audit: ' . $report->url,
            '',
            ...$this->resultLines($report->results),
            '',
            $this->summaryLine($report->results),
            '',
        ];

        return implode(PHP_EOL, $lines);
    }

    public function renderError(string $url, string $message): string
    {
        // The message already names the URL.
        return $message . PHP_EOL;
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
            $nameWidth = max($nameWidth, mb_strlen($result->ruleName));
        }

        $lines = [];
        foreach ($results as $result) {
            $lines[] = sprintf(
                ' %s %s  %s',
                $this->marker($result->status),
                $this->pad($result->ruleName, $nameWidth),
                $result->message,
            );
        }

        return $lines;
    }

    /**
     * @param list<Outcome> $results
     */
    private function summaryLine(array $results): string
    {
        $counts = $this->summary->countByStatus($results);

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
        $marker = $this->useEmoji ? self::ICONS[$status->value] : self::PLAIN_LABELS[$status->value];

        return $this->colorize($marker, $status);
    }

    private function summaryLabel(Status $status): string
    {
        return $this->useEmoji ? trim(self::ICONS[$status->value]) : strtolower($status->value);
    }

    private function colorize(string $text, Status $status): string
    {
        if (!$this->useColor) {
            return $text;
        }

        return self::COLORS[$status->value] . $text . self::COLOR_RESET;
    }

    /**
     * Multibyte-safe right padding (str_pad counts bytes, not characters).
     */
    private function pad(string $text, int $width): string
    {
        return $text . str_repeat(' ', max(0, $width - mb_strlen($text)));
    }
}
