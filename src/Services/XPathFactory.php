<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services;

use DOMDocument;
use DOMXPath;

final class XPathFactory
{
    private const UTF8_BOM = "\xEF\xBB\xBF";

    public function create(string $html): DOMXPath
    {
        $document = new DOMDocument();

        $previous = libxml_use_internal_errors(true);

        try {
            $document->loadHTML($this->toUtf8Input($html === '' ? '<html></html>' : $html), LIBXML_PARSEHUGE);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return new DOMXPath($document);
    }

    /**
     * @return non-empty-string
     */
    private function toUtf8Input(string $html): string
    {
        if (!mb_check_encoding($html, 'UTF-8')) {
            $html = mb_scrub($html, 'UTF-8');
        }

        $html = preg_replace('~(<meta\b[^>]*?)\bcharset(?=\s*=)~i', '$1data-encoding', $html) ?? $html;

        return self::UTF8_BOM . $html;
    }
}
