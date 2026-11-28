<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Rules;

use Aratornv1\SeoChecker\Interfaces\RuleInterface;
use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Services\Parsing\MetaTagReader;
use Aratornv1\SeoChecker\Services\Support\Text;
use DOMXPath;

/**
 * Checks the core Open Graph tags (og:title, og:description, og:image).
 *
 * They control how a link looks when shared in social networks and
 * messengers, which drives clicks and shares from those channels.
 */
final class OpenGraphRule implements RuleInterface
{
    private const REQUIRED_TAGS = ['og:title', 'og:description', 'og:image'];

    private readonly MetaTagReader $meta;

    public function __construct(?MetaTagReader $meta = null)
    {
        $this->meta = $meta ?? new MetaTagReader();
    }

    public function getName(): string
    {
        return 'Open Graph';
    }

    public function check(DOMXPath $xpath): Outcome
    {
        $values = [];
        $missing = [];

        foreach (self::REQUIRED_TAGS as $property) {
            $value = $this->firstNonEmpty($this->meta->contentsByProperty($xpath, $property));

            if ($value === null) {
                $missing[] = $property;
            } else {
                $values[$property] = $value;
            }
        }

        if (count($missing) === count(self::REQUIRED_TAGS)) {
            return Outcome::warning('Open Graph is not set up (no og:title, og:description, og:image)');
        }

        if ($missing !== []) {
            return Outcome::warning('Missing Open Graph tags: ' . implode(', ', $missing));
        }

        if (preg_match('#^https?://#i', $values['og:image'] ?? '') !== 1) {
            return Outcome::warning(
                'og:image must be an absolute URL (otherwise social networks will not show the image)',
            );
        }

        return Outcome::success('All basic Open Graph tags are present');
    }

    /**
     * @param list<string> $contents
     */
    private function firstNonEmpty(array $contents): ?string
    {
        foreach ($contents as $content) {
            $text = Text::normalize($content);
            if ($text !== '') {
                return $text;
            }
        }

        return null;
    }
}
