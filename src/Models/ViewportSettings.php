<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Models;

/**
 * The settings declared in a viewport meta tag. Names and values are
 * compared case-insensitively.
 */
final readonly class ViewportSettings
{
    /** @var array<string, string> */
    private array $directives;

    /**
     * @param array<string, string> $directives name => value
     */
    public function __construct(array $directives)
    {
        $normalized = [];
        foreach ($directives as $name => $value) {
            // PHP turns a numeric array key such as "1" into an int, hence the cast.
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

        // A non-numeric value (e.g. "yes") is ignored by browsers; casting it
        // to float would wrongly give 0 and look like a zoom lock.
        $maximumScale = $this->directives['maximum-scale'] ?? '';

        return is_numeric($maximumScale) && (float) $maximumScale <= 1.0;
    }
}
