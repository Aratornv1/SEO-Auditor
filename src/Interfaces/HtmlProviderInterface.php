<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Interfaces;

use Aratornv1\SeoChecker\Exception\FetchException;

/**
 * Source of page HTML.
 *
 * Analyzer depends on this abstraction instead of the network (Dependency
 * Inversion Principle): a page fetcher is used in production, a stub in tests.
 */
interface HtmlProviderInterface
{
    /**
     * @throws FetchException when the HTML cannot be obtained
     */
    public function fetch(string $url): string;
}
