<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Parsing;

use DOMText;
use DOMXPath;

/**
 * Counts the words a visitor can see on a page.
 */
final class WordCounter
{
    // Text nodes in <body> that a visitor actually sees.
    private const VISIBLE_TEXT = '//body//text()'
        . '[not(ancestor::script or ancestor::style or ancestor::noscript or ancestor::template)]';

    // A word: letters or digits, optionally joined by an apostrophe or a hyphen (don't, e-mail).
    private const WORD = "/[\\p{L}\\p{N}]+(?:['’ʼ-][\\p{L}\\p{N}]+)*/u";

    public function count(DOMXPath $xpath): int
    {
        $nodes = $xpath->query(self::VISIBLE_TEXT);
        if ($nodes === false) {
            return 0;
        }

        $text = '';
        foreach ($nodes as $node) {
            if ($node instanceof DOMText) {
                // A space between nodes, so "<b>one</b>two" is not glued into one word.
                $text .= ' ' . $node->data;
            }
        }

        $count = preg_match_all(self::WORD, $text);

        return $count === false ? 0 : $count;
    }
}
