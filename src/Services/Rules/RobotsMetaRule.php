<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Rules;

use Aratornv1\SeoChecker\Interfaces\RuleInterface;
use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Services\Parsing\RobotsDirectiveReader;
use DOMXPath;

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

    public function check(DOMXPath $xpath): Outcome
    {
        $directives = $this->directiveReader->read($xpath);

        if (in_array('noindex', $directives, true) || in_array('none', $directives, true)) {
            return Outcome::error('The page is blocked from indexing (noindex in meta robots)');
        }

        if (in_array('nofollow', $directives, true)) {
            return Outcome::warning('Links on the page are not followed (nofollow in meta robots)');
        }

        if ($directives === []) {
            return Outcome::success('No indexing restrictions (no meta robots, the default applies)');
        }

        return Outcome::success('The page can be indexed');
    }
}
