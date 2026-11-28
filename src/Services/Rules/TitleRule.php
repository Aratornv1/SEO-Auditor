<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Rules;

use Aratornv1\SeoChecker\Interfaces\RuleInterface;
use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Services\Support\LengthCheck;
use Aratornv1\SeoChecker\Services\Support\Text;
use DOMElement;
use DOMXPath;

/**
 * Checks that the page has a single, non-empty <title> of a sensible length.
 *
 * The title is one of the strongest ranking signals and is shown as the
 * headline of the search snippet. Titles that are too long get truncated,
 * titles that are too short do not describe the page.
 */
final class TitleRule implements RuleInterface
{
    /**
     * Thresholds are injected so the rule stays configurable without
     * modification (Open/Closed Principle).
     */
    public function __construct(
        private readonly int $minLength = 30,
        private readonly int $maxLength = 60,
    ) {
    }

    public function getName(): string
    {
        return 'Title';
    }

    public function check(DOMXPath $xpath): Outcome
    {
        $titles = $xpath->query('//head/title');

        if ($titles === false || $titles->length === 0) {
            return Outcome::error('The <title> tag is missing');
        }

        $filled = [];
        foreach ($titles as $title) {
            if (!$title instanceof DOMElement) {
                continue;
            }

            $text = Text::normalize($title->textContent);
            if ($text !== '') {
                $filled[] = $text;
            }
        }

        // Every <title> is empty.
        if ($filled === []) {
            return Outcome::error('The <title> tag is empty');
        }

        if ($titles->length > 1) {
            return Outcome::warning(sprintf(
                'Several <title> tags found (%d), there should be only one',
                $titles->length,
            ));
        }

        return LengthCheck::outcome($filled[0], $this->minLength, $this->maxLength, 'Title');
    }
}
