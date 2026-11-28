<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Rules;

use Aratornv1\SeoChecker\Interfaces\RuleInterface;
use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Services\Parsing\InsecureResourceFinder;
use Aratornv1\SeoChecker\Services\Support\ExampleList;
use DOMXPath;

/**
 * Finds resources that are loaded over plain http:// (mixed content).
 *
 * On an HTTPS page browsers block "active" resources (scripts, stylesheets,
 * frames) loaded over http://, which breaks the page, and warn about
 * "passive" ones (images, video, audio). Links (<a href>) are not resources
 * and are not checked.
 *
 * Rules see only the DOM, not the page URL, so this rule cannot tell whether
 * the page itself is served over HTTPS: any http:// resource is reported.
 */
final class MixedContentRule implements RuleInterface
{
    private const MAX_EXAMPLES = 3;

    public function __construct(
        private readonly InsecureResourceFinder $resources = new InsecureResourceFinder(),
    ) {
    }

    public function getName(): string
    {
        return 'Mixed content';
    }

    public function check(DOMXPath $xpath): Outcome
    {
        $scriptsStylesAndFrames = $this->resources->findScriptsStylesAndFrames($xpath);

        if ($scriptsStylesAndFrames !== []) {
            return Outcome::error(sprintf(
                'Scripts, styles or frames are loaded over http:// (%s): browsers block them on an HTTPS page',
                ExampleList::format($scriptsStylesAndFrames, self::MAX_EXAMPLES),
            ));
        }

        $imagesAndMedia = $this->resources->findImagesAndMedia($xpath);

        if ($imagesAndMedia !== []) {
            return Outcome::warning(sprintf(
                'Images or media are loaded over http:// (%s): this is mixed content on an HTTPS page',
                ExampleList::format($imagesAndMedia, self::MAX_EXAMPLES),
            ));
        }

        return Outcome::success('No resources are loaded over http://');
    }
}
