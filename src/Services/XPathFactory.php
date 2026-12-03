<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services;

use DOMDocument;
use DOMXPath;

final class XPathFactory
{
    public function create(string $html): DOMXPath
    {
        $document = new DOMDocument();

        $previous = libxml_use_internal_errors(true);

        try {
            $document->loadHTML($html === '' ? '<html></html>' : $this->toAsciiEntities($html), LIBXML_PARSEHUGE);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return new DOMXPath($document);
    }

    private function toAsciiEntities(string $html): string
    {
        return mb_encode_numericentity($html, [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8');
    }
}
