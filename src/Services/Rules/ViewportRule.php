<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Rules;

use Aratornv1\SeoChecker\Interfaces\RuleInterface;
use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Services\Parsing\MetaTagReader;
use Aratornv1\SeoChecker\Services\Parsing\ViewportParser;
use DOMXPath;

/**
 * Checks the viewport meta tag.
 *
 * Google indexes the mobile version of a page first. Without a proper
 * viewport the page is rendered as a zoomed-out desktop layout and is
 * considered not mobile friendly.
 */
final class ViewportRule implements RuleInterface
{
    private readonly MetaTagReader $meta;

    private readonly ViewportParser $parser;

    public function __construct(?MetaTagReader $meta = null, ?ViewportParser $parser = null)
    {
        $this->meta = $meta ?? new MetaTagReader();
        $this->parser = $parser ?? new ViewportParser();
    }

    public function getName(): string
    {
        return 'Viewport';
    }

    public function check(DOMXPath $xpath): Outcome
    {
        $tags = $this->meta->contentsByName($xpath, 'viewport');

        if ($tags === []) {
            return Outcome::error('The viewport meta tag is missing (the page is not mobile friendly)');
        }

        // Use the first tag that actually has content.
        $content = '';
        foreach ($tags as $tag) {
            if (trim($tag) !== '') {
                $content = $tag;
                break;
            }
        }

        $directives = $this->parser->parse($content);

        if (($directives['width'] ?? null) !== 'device-width') {
            return Outcome::warning('The viewport does not set width=device-width');
        }

        if ($this->blocksZoom($directives)) {
            return Outcome::warning(
                'The viewport disables zooming (user-scalable=no / maximum-scale=1), '
                . 'which hurts accessibility'
            );
        }

        return Outcome::success('The viewport is configured correctly');
    }

    /**
     * @param array<string, string> $directives
     */
    private function blocksZoom(array $directives): bool
    {
        if (in_array($directives['user-scalable'] ?? '', ['no', '0'], true)) {
            return true;
        }

        // A non-numeric value (e.g. "yes") is ignored by browsers; casting it
        // to float would wrongly give 0 and look like a zoom lock.
        return isset($directives['maximum-scale'])
            && is_numeric($directives['maximum-scale'])
            && (float) $directives['maximum-scale'] <= 1.0;
    }
}
