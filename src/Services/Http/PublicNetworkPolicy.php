<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Http;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Interfaces\NetworkPolicyInterface;
use Aratornv1\SeoChecker\Services\Support\Text;
use Closure;

final class PublicNetworkPolicy implements NetworkPolicyInterface
{
    private const BLOCKED_IPV6_PREFIXES = ["\xFF", "\x00\x64\xFF\x9B", "\x20\x01\x00\x00"];

    /**
     * @param Closure(string): list<string>|null $resolver
     */
    public function __construct(
        private readonly ?Closure $resolver = null,
    ) {
    }

    public function addressesFor(string $url): array
    {
        $host = trim((string) parse_url($url, PHP_URL_HOST), '[]');

        $addresses = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : $this->resolve($host);

        if ($addresses === []) {
            throw new FetchException(sprintf('Could not resolve the host of %s', Text::shorten($url)));
        }

        foreach ($addresses as $address) {
            if (!$this->allows($address)) {
                throw new FetchException(sprintf(
                    'Refused to request %s: it points to a non-public address',
                    Text::shorten($url),
                ));
            }
        }

        return $addresses;
    }

    public function allows(string $address): bool
    {
        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) === false) {
            return false;
        }

        $packed = (string) inet_pton($address);

        if (strlen($packed) === 4) {
            return ord($packed[0]) < 224 && !str_starts_with($packed, "\xC0\x58\x63");
        }

        foreach (self::BLOCKED_IPV6_PREFIXES as $prefix) {
            if (str_starts_with($packed, $prefix)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<string>
     */
    private function resolve(string $host): array
    {
        if ($this->resolver !== null) {
            return ($this->resolver)($host);
        }

        if ($host === '') {
            return [];
        }

        $addresses = gethostbynamel($host) ?: [];

        foreach (@dns_get_record($host, DNS_AAAA) ?: [] as $record) {
            if (isset($record['ipv6']) && is_string($record['ipv6'])) {
                $addresses[] = $record['ipv6'];
            }
        }

        return $addresses;
    }
}
