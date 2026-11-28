<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Models;

final readonly class ViewportSettings
{
    /** @var array<string, string> */
    private array $directives;

    /**
     * @param array<string, string> $directives
     */
    public function __construct(array $directives)
    {
        $normalized = [];
        foreach ($directives as $name => $value) {
            $normalized[strtolower(trim((string) $name))] = strtolower(trim($value));
        }

        $this->directives = $normalized;
    }

    public function usesDeviceWidth(): bool
    {
        return ($this->directives['width'] ?? null) === 'device-width';
    }

    public function blocksZoom(): bool
    {
        if (in_array($this->directives['user-scalable'] ?? '', ['no', '0'], true)) {
            return true;
        }

        $maximumScale = $this->directives['maximum-scale'] ?? '';

        return is_numeric($maximumScale) && (float) $maximumScale <= 1.0;
    }
}
