<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Rules;

use Aratornv1\SeoChecker\Interfaces\RuleInterface;
use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Models\PageContext;
use Aratornv1\SeoChecker\Services\Parsing\InsecureResourceFinder;
use Aratornv1\SeoChecker\Services\Support\ExampleList;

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

    public function check(PageContext $page): Outcome
    {
        if ($page->wasDowngradedFromHttps()) {
            return Outcome::warning('The HTTPS address redirects to plain HTTP, so the page is not protected');
        }

        if (!$page->isHttps()) {
            return Outcome::success('The page is not served over HTTPS, so mixed content does not apply');
        }

        $xpath = $page->xpath;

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
