<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Rules;

use Aratornv1\SeoChecker\Interfaces\RuleInterface;
use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Models\PageContext;
use Aratornv1\SeoChecker\Services\Parsing\RobotsDirectiveReader;

final class RobotsMetaRule implements RuleInterface
{
    public function __construct(
        private readonly RobotsDirectiveReader $directiveReader = new RobotsDirectiveReader(),
    ) {
    }

    public function getName(): string
    {
        return 'Robots meta';
    }

    public function check(PageContext $page): Outcome
    {
        $fromMeta = $this->directiveReader->read($page->xpath);
        $fromHeader = $this->directiveReader->readHeaderValues($page->headerValues('x-robots-tag'));

        foreach (['meta robots' => $fromMeta, 'the X-Robots-Tag header' => $fromHeader] as $source => $directives) {
            if (in_array('noindex', $directives, true) || in_array('none', $directives, true)) {
                return Outcome::error(sprintf('The page is blocked from indexing (noindex in %s)', $source));
            }
        }

        foreach (['meta robots' => $fromMeta, 'the X-Robots-Tag header' => $fromHeader] as $source => $directives) {
            if (in_array('nofollow', $directives, true)) {
                return Outcome::warning(sprintf('Links on the page are not followed (nofollow in %s)', $source));
            }
        }

        if ($fromMeta === [] && $fromHeader === []) {
            return Outcome::success(
                'No indexing restrictions (nothing applies in meta robots or X-Robots-Tag, so the default is used)'
            );
        }

        return Outcome::success('The page can be indexed');
    }
}
