<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Parsing;

use Aratornv1\SeoChecker\Services\Support\XPathFunctions;
use DOMAttr;
use DOMXPath;

/**
 * Finds resources that a page loads over plain http://.
 *
 * "Active" resources (scripts, stylesheets, frames) can change the page;
 * "passive" ones (images, video, audio) are only displayed. Links (<a href>)
 * are not resources and are not searched.
 */
final class InsecureResourceFinder
{
    private const PASSIVE = [
        '//img/@src',
        '//img/@srcset',
        '//source/@src',
        '//source/@srcset',
        '//video/@src',
        '//video/@poster',
        '//audio/@src',
    ];

    /**
     * @return list<string>
     */
    public function active(DOMXPath $xpath): array
    {
        $stylesheet = sprintf(
            "//link[contains(concat(' ', normalize-space(%s), ' '), ' stylesheet ')]/@href",
            XPathFunctions::lower('@rel'),
        );

        return $this->find($xpath, ['//script/@src', $stylesheet, '//iframe/@src', '//embed/@src', '//object/@data']);
    }

    /**
     * @return list<string>
     */
    public function passive(DOMXPath $xpath): array
    {
        return $this->find($xpath, self::PASSIVE);
    }

    /**
     * Unique http:// URLs found by the queries, in document order per query.
     *
     * @param list<string> $queries XPath expressions that select attributes
     *
     * @return list<string>
     */
    private function find(DOMXPath $xpath, array $queries): array
    {
        $urls = [];

        foreach ($queries as $query) {
            $attributes = $xpath->query($query);
            if ($attributes === false) {
                continue;
            }

            foreach ($attributes as $attribute) {
                if (!$attribute instanceof DOMAttr) {
                    continue;
                }

                foreach ($this->candidates($attribute) as $url) {
                    if (preg_match('#^http://#i', $url) === 1) {
                        $urls[$url] = true;
                    }
                }
            }
        }

        return array_keys($urls);
    }

    /**
     * URLs in one attribute. A srcset holds several "url width" pairs
     * separated by commas; every other attribute holds a single URL.
     *
     * @return list<string>
     */
    private function candidates(DOMAttr $attribute): array
    {
        $value = trim($attribute->value);

        if ($attribute->name !== 'srcset') {
            return [$value];
        }

        $urls = [];
        foreach (explode(',', $value) as $candidate) {
            $url = strtok(trim($candidate), " \t\n");
            if ($url !== false) {
                $urls[] = $url;
            }
        }

        return $urls;
    }
}
