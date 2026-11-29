<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Parsing;

use Aratornv1\SeoChecker\Services\Support\XPathHelper;
use DOMAttr;
use DOMXPath;

final class InsecureResourceFinder
{
    private const MEDIA_QUERIES = [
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
    public function findScriptsStylesAndFrames(DOMXPath $xpath): array
    {
        $stylesheet = sprintf(
            "//link[contains(concat(' ', normalize-space(%s), ' '), ' stylesheet ')]/@href",
            XPathHelper::lowercaseExpression('@rel'),
        );

        return $this->find($xpath, ['//script/@src', $stylesheet, '//iframe/@src', '//embed/@src', '//object/@data']);
    }

    /**
     * @return list<string>
     */
    public function findImagesAndMedia(DOMXPath $xpath): array
    {
        return $this->find($xpath, self::MEDIA_QUERIES);
    }

    /**
     * @param list<string> $queries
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

                foreach ($this->extractUrls($attribute) as $url) {
                    if (preg_match('#^http://#i', $url) === 1) {
                        $urls[$url] = true;
                    }
                }
            }
        }

        return array_keys($urls);
    }

    /**
     * @return list<string>
     */
    private function extractUrls(DOMAttr $attribute): array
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
