<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Interfaces;

use Aratornv1\SeoChecker\Exception\FetchException;

interface NetworkPolicyInterface
{
    /**
     * @return non-empty-list<string>
     *
     * @throws FetchException
     */
    public function addressesFor(string $url): array;

    public function allows(string $address): bool;
}
