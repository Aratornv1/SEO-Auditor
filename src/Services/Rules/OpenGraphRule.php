<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Rules;

use Aratornv1\SeoChecker\Interfaces\RuleInterface;
use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Models\PageContext;
use Aratornv1\SeoChecker\Services\Parsing\MetaTagReader;
use Aratornv1\SeoChecker\Services\Support\Text;
use Aratornv1\SeoChecker\Services\Support\Url;

final class OpenGraphRule implements RuleInterface
{
    private const REQUIRED_TAGS = ['og:title', 'og:description', 'og:image'];

    public function __construct(
        private readonly MetaTagReader $meta = new MetaTagReader(),
    ) {
    }

    public function getName(): string
    {
        return 'Open Graph';
    }

    public function check(PageContext $page): Outcome
    {
        $xpath = $page->xpath;

        $values = [];
        $missing = [];

        foreach (self::REQUIRED_TAGS as $property) {
            $value = Text::nonEmpty($this->meta->contentsByProperty($xpath, $property))[0] ?? null;

            if ($value === null) {
                $missing[] = $property;
                continue;
            }

            $values[$property] = $value;
        }

        if (count($missing) === count(self::REQUIRED_TAGS)) {
            return Outcome::warning('Open Graph is not set up (no og:title, og:description, og:image)');
        }

        if ($missing !== []) {
            return Outcome::warning('Missing Open Graph tags: ' . implode(', ', $missing));
        }

        if (!Url::isAbsoluteHttp($values['og:image'] ?? '')) {
            return Outcome::warning(
                'og:image must be an absolute URL (otherwise social networks will not show the image)',
            );
        }

        return Outcome::success('All basic Open Graph tags are present');
    }
}
