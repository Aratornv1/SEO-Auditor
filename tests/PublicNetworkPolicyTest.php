<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Tests;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Services\Http\PublicNetworkPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PublicNetworkPolicyTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function blockedAddressProvider(): iterable
    {
        $addresses = [
            '127.0.0.1', '10.1.2.3', '172.16.5.5', '192.168.0.1', '169.254.169.254', '100.64.0.1', '0.0.0.0',
            '224.0.0.1', '255.255.255.255', '192.88.99.1', '::1', '::', 'fe80::1', 'fd00:ec2::254', 'ff02::1',
            '::ffff:127.0.0.1', '64:ff9b::7f00:1', '2002:7f00:1::', 'not an address',
        ];

        foreach ($addresses as $address) {
            yield $address => [$address];
        }
    }

    #[DataProvider('blockedAddressProvider')]
    public function testNonPublicAddressesAreBlocked(string $address): void
    {
        self::assertFalse((new PublicNetworkPolicy())->allows($address));
    }

    public function testPublicAddressesAreAllowed(): void
    {
        $policy = new PublicNetworkPolicy();

        self::assertTrue($policy->allows('8.8.8.8'));
        self::assertTrue($policy->allows('2001:4860:4860::8888'));
    }

    public function testResolvedPublicAddressesAreReturned(): void
    {
        $policy = new PublicNetworkPolicy(static fn (string $host): array => ['8.8.8.8']);

        self::assertSame(['8.8.8.8'], $policy->addressesFor('https://example.com/page'));
    }

    /**
     * @return iterable<string, array{string, list<string>, string}>
     */
    public static function refusedUrlProvider(): iterable
    {
        yield 'private result' => ['http://internal.example/', ['10.0.0.1'], 'non-public'];
        yield 'one private among public' => ['http://mixed.example/', ['8.8.8.8', '127.0.0.1'], 'non-public'];
        yield 'literal address' => ['http://169.254.169.254/', ['8.8.8.8'], 'non-public'];
        yield 'literal IPv6 address' => ['http://[::1]/', ['8.8.8.8'], 'non-public'];
        yield 'unresolved' => ['http://nowhere.example/', [], 'Could not resolve'];
    }

    /**
     * @param list<string> $resolved
     */
    #[DataProvider('refusedUrlProvider')]
    public function testRefusedUrls(string $url, array $resolved, string $message): void
    {
        $this->expectException(FetchException::class);
        $this->expectExceptionMessage($message);

        (new PublicNetworkPolicy(static fn (string $host): array => $resolved))->addressesFor($url);
    }
}
