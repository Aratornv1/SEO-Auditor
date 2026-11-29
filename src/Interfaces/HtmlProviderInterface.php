<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Interfaces;

use Aratornv1\SeoChecker\Exception\FetchException;

interface HtmlProviderInterface
{
    /**
     * @throws FetchException
     */
    public function fetch(string $url): string;
}
