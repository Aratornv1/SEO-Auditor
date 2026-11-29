<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Interfaces;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Models\HttpResponse;

interface TransportInterface
{
    public const MAX_REDIRECTS = 5;

    /**
     * @throws FetchException
     */
    public function request(string $url): HttpResponse;
}
