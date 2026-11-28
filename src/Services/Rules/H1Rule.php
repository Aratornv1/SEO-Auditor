<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Rules;

use Aratornv1\SeoChecker\Interfaces\RuleInterface;
use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Services\Support\Text;
use Aratornv1\SeoChecker\Services\Support\XPathHelper;
use DOMElement;
use DOMNode;
use DOMXPath;

final class H1Rule implements RuleInterface
{
    private const PREVIEW_LENGTH = 50;

    public function getName(): string
    {
        return 'H1';
    }

    public function check(DOMXPath $xpath): Outcome
    {
        $headings = $xpath->query('//h1');

        if ($headings === false || $headings->length === 0) {
            return Outcome::error('The page has no <h1>');
        }

        $names = [];
        foreach ($headings as $heading) {
            if (!$heading instanceof DOMElement) {
                continue;
            }

            $name = $this->accessibleName($xpath, $heading);
            if ($name !== '') {
                $names[] = $name;
            }
        }

        if ($names === []) {
            return Outcome::error('The <h1> tag is empty (no text and no alt on an image inside it)');
        }

        if ($headings->length > 1) {
            return Outcome::warning(sprintf(
                'Found %d %s, there should be only one',
                $headings->length,
                Text::plural($headings->length, '<h1> tag', '<h1> tags'),
            ));
        }

        return Outcome::success(sprintf('One <h1>: "%s"', mb_strimwidth($names[0], 0, self::PREVIEW_LENGTH, '…')));
    }

    private function accessibleName(DOMXPath $xpath, DOMNode $heading): string
    {
        $text = Text::normalize($heading->textContent);

        if ($text !== '') {
            return $text;
        }

        return Text::normalize(XPathHelper::stringValue($xpath, './/img/@alt', $heading));
    }
}
