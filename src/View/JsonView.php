<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\View;

use Aratornv1\SeoChecker\Interfaces\ViewInterface;
use Aratornv1\SeoChecker\Models\AuditReport;
use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Services\Support\OutputSanitizer;

final class JsonView implements ViewInterface
{
    private const FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR;

    public function render(AuditReport $report): string
    {
        return $this->encode([
            'url' => $report->url,
            ...($report->wasRedirected() ? ['requestedUrl' => $report->requestedUrl] : []),
            'results' => array_map(
                static fn (Outcome $result): array => [
                    'rule' => $result->ruleName,
                    'status' => $result->status->value,
                    'message' => $result->message,
                ],
                $report->results,
            ),
        ]);
    }

    public function renderError(string $url, string $message): string
    {
        return $this->encode(['url' => $url, 'error' => $message]);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function encode(array $data): string
    {
        return OutputSanitizer::escapeJsonControls(json_encode($data, self::FLAGS)) . PHP_EOL;
    }
}
