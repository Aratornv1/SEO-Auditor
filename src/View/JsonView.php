<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\View;

use Aratornv1\SeoChecker\Interfaces\ViewInterface;
use Aratornv1\SeoChecker\Models\AuditReport;
use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Services\Support\Text;

final class JsonView implements ViewInterface
{
    private const FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR;

    public function render(AuditReport $report): string
    {
        return $this->encode([
            'url' => $report->url,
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
        return $this->escapeTerminalControls(json_encode($data, self::FLAGS)) . PHP_EOL;
    }

    private function escapeTerminalControls(string $json): string
    {
        return (string) preg_replace_callback(
            '/[\x{7F}-\x{9F}' . Text::BIDI_CONTROLS . ']/u',
            static fn (array $match): string => sprintf('\u%04x', mb_ord($match[0], 'UTF-8')),
            $json,
        );
    }
}
