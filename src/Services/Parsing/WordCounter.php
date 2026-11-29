<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Parsing;

use Aratornv1\SeoChecker\Services\Support\XPathHelper;
use DOMText;
use DOMXPath;

final class WordCounter
{
    private const VISIBLE_TEXT = '//body//text()'
        . '[not(ancestor::script or ancestor::style or ancestor::noscript or ancestor::template)]';

    private const WORD = "/[\\p{L}\\p{N}]+(?:['’ʼ-][\\p{L}\\p{N}]+)*/u";

    public function count(DOMXPath $xpath): int
    {
        $text = '';
        foreach (XPathHelper::nodes($xpath, self::VISIBLE_TEXT, DOMText::class) as $node) {
            $text .= ' ' . $node->data;
        }

        $count = preg_match_all(self::WORD, $text);

        return $count === false ? 0 : $count;
    }
}
