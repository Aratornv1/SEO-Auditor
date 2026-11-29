<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Rules;

use Aratornv1\SeoChecker\Interfaces\RuleInterface;
use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Services\Parsing\CanonicalLinkFinder;
use Aratornv1\SeoChecker\Services\Parsing\MetaTagReader;
use Aratornv1\SeoChecker\Services\Support\ExampleList;
use Aratornv1\SeoChecker\Services\Support\Text;
use Aratornv1\SeoChecker\Services\Support\Url;
use DOMXPath;

final class CanonicalRule implements RuleInterface
{
    private const MAX_LISTED_URLS = 3;

    private readonly MetaTagReader $meta;

    private readonly CanonicalLinkFinder $links;

    public function __construct(?MetaTagReader $meta = null, ?CanonicalLinkFinder $links = null)
    {
        $this->meta = $meta ?? new MetaTagReader();
        $this->links = $links ?? new CanonicalLinkFinder();
    }

    public function getName(): string
    {
        return 'Canonical';
    }

    public function check(DOMXPath $xpath): Outcome
    {
        $links = $this->links->find($xpath);

        return $this->checkDeclarations($links)
            ?? $this->checkHref($links[0])
            ?? $this->compareWithOgUrl($links[0], $this->findOgUrl($xpath));
    }

    /**
     * @param list<string> $links
     */
    private function checkDeclarations(array $links): ?Outcome
    {
        if ($links === []) {
            return Outcome::warning('The <link rel="canonical"> tag is missing');
        }

        $unique = array_values(array_unique($links));

        if (count($unique) > 1) {
            return Outcome::error(sprintf(
                'Several different canonical URLs found, search engines may ignore all of them: %s',
                $this->listUrls($unique),
            ));
        }

        if (count($links) > 1) {
            return Outcome::warning(sprintf('The canonical tag is duplicated (found %d)', count($links)));
        }

        return null;
    }

    private function checkHref(string $href): ?Outcome
    {
        if ($href === '') {
            return Outcome::error('The canonical href attribute is empty');
        }

        if (!Url::isAbsoluteHttp($href)) {
            return Outcome::warning(sprintf('Canonical must be an absolute URL, currently: %s', Text::shorten($href)));
        }

        return null;
    }

    private function compareWithOgUrl(string $href, ?string $ogUrl): Outcome
    {
        if ($ogUrl !== null && Url::normalize($ogUrl) !== Url::normalize($href)) {
            return Outcome::warning(sprintf(
                'Canonical (%s) and og:url (%s) point to different URLs; '
                . 'canonical is treated as the main one, align og:url',
                Text::shorten($href),
                Text::shorten($ogUrl),
            ));
        }

        return Outcome::success($ogUrl !== null
            ? sprintf('Canonical points to %s (matches og:url)', Text::shorten($href))
            : sprintf('Canonical points to %s', Text::shorten($href)));
    }

    private function findOgUrl(DOMXPath $xpath): ?string
    {
        foreach ($this->meta->contentsByProperty($xpath, 'og:url') as $content) {
            $url = Text::normalize($content);

            if ($url !== '' && Url::isAbsoluteHttp($url)) {
                return $url;
            }
        }

        return null;
    }

    /**
     * @param list<string> $urls
     */
    private function listUrls(array $urls): string
    {
        return ExampleList::format(
            array_map(static fn (string $url): string => $url === '' ? '(empty href)' : $url, $urls),
            self::MAX_LISTED_URLS,
        );
    }
}
