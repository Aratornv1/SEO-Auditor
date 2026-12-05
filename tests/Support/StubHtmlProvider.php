<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Tests\Support;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Interfaces\HtmlProviderInterface;
use Aratornv1\SeoChecker\Models\FetchedPage;

final class StubHtmlProvider implements HtmlProviderInterface
{
    /** @var list<string> */
    public array $requested = [];

    /**
     * @param array<string, string> $pages
     */
    public function __construct(private readonly array $pages = [])
    {
    }

    public function fetch(string $url): FetchedPage
    {
        $this->requested[] = $url;

        $html = $this->pages[$url] ?? throw new FetchException('Could not download ' . $url);

        return new FetchedPage($url, $html);
    }
}
