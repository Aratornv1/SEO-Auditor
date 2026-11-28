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

/**
 * Checks <link rel="canonical"> and that the page declares one main address.
 *
 * The canonical URL tells search engines which version of a page is the main
 * one, which protects from duplicate-content problems caused by URL
 * parameters, tracking tags or www / non-www variants. A page can name its
 * address in several places (canonical, og:url); when they disagree, the
 * search engine and the social networks get different "main" links for the
 * same content, so the rule reports the mismatch.
 */
final class CanonicalRule implements RuleInterface
{
    // How many conflicting addresses are listed in a message.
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

        if ($links === []) {
            return Outcome::warning('The <link rel="canonical"> tag is missing');
        }

        $unique = array_values(array_unique($links));

        // Several different addresses for the same page: there is no single
        // main link, and search engines may ignore all of them.
        if (count($unique) > 1) {
            return Outcome::error(sprintf(
                'Several different canonical URLs found, search engines may ignore all of them: %s',
                $this->listUrls($unique),
            ));
        }

        if (count($links) > 1) {
            return Outcome::warning(sprintf('The canonical tag is duplicated (found %d)', count($links)));
        }

        $href = $unique[0];

        if ($href === '') {
            return Outcome::error('The canonical href attribute is empty');
        }

        if (!Url::isAbsoluteHttp($href)) {
            return Outcome::warning(sprintf('Canonical must be an absolute URL, currently: %s', $href));
        }

        $ogUrl = $this->findOgUrl($xpath);

        if ($ogUrl !== null && Url::normalize($ogUrl) !== Url::normalize($href)) {
            return Outcome::warning(sprintf(
                'Canonical (%s) and og:url (%s) point to different URLs; '
                . 'canonical is treated as the main one, align og:url',
                $href,
                $ogUrl,
            ));
        }

        return Outcome::success($ogUrl !== null
            ? sprintf('Canonical points to %s (matches og:url)', $href)
            : sprintf('Canonical points to %s', $href));
    }

    /**
     * The first non-empty absolute og:url, or null when there is nothing to
     * compare with. An empty or relative og:url is not this rule's concern
     * (OpenGraphRule covers Open Graph quality).
     */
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
