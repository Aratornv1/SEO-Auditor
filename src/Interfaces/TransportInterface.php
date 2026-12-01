<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Interfaces;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Models\HttpResponse;

interface TransportInterface
{
    /**
     * @throws FetchException
     */
    public function request(string $url): HttpResponse;
}
