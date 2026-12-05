<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Tests;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Interfaces\HtmlProviderInterface;
use Aratornv1\SeoChecker\Interfaces\NetworkPolicyInterface;
use Aratornv1\SeoChecker\Models\ByteSize;
use Aratornv1\SeoChecker\Services\Http\PageFetcherFactory;
use Aratornv1\SeoChecker\Services\Http\PublicNetworkPolicy;
use Aratornv1\SeoChecker\Tests\Support\LocalServer;
use PHPUnit\Framework\TestCase;

final class NetworkPolicyFetchTest extends TestCase
{
    private static LocalServer $server;

    public static function setUpBeforeClass(): void
    {
        self::$server = new LocalServer();
        self::$server->start(__DIR__ . '/Fixtures/router.php');
    }

    public static function tearDownAfterClass(): void
    {
        self::$server->stop();
    }

    public function testPublicPolicyRefusesTheLocalServer(): void
    {
        $this->expectException(FetchException::class);
        $this->expectExceptionMessage('non-public');

        $this->fetcher(new PublicNetworkPolicy())->fetch(self::$server->url('/ok'));
    }

    public function testRedirectsAreFollowedWhenEveryHopIsAllowed(): void
    {
        $page = $this->fetcher($this->loopbackOnly())->fetch(self::$server->url('/redirect'));

        self::assertStringContainsString('Fixture page', $page->html);
        self::assertSame(self::$server->url('/ok'), $page->url);
    }

    public function testRedirectToARefusedAddressIsNotRequested(): void
    {
        $this->expectException(FetchException::class);
        $this->expectExceptionMessageMatches('~^Refused 169\.254\.169\.254 \(redirected from \S+/redirect-internal\)$~');

        $this->fetcher($this->loopbackOnly())->fetch(self::$server->url('/redirect-internal'));
    }

    public function testRedirectToALocalFileIsRefused(): void
    {
        $this->expectException(FetchException::class);

        $this->fetcher($this->loopbackOnly())->fetch(self::$server->url('/redirect-to-file'));
    }

    public function testRedirectLoopIsStopped(): void
    {
        $this->expectException(FetchException::class);
        $this->expectExceptionMessage('too many redirects');

        $this->fetcher($this->loopbackOnly())->fetch(self::$server->url('/redirect-loop'));
    }

    public function testConnectionGoesToTheResolvedAddress(): void
    {
        $url = str_replace('127.0.0.1', 'pinned.invalid', self::$server->url('/ok'));

        self::assertStringContainsString('Fixture page', $this->fetcher($this->loopbackOnly())->fetch($url)->html);
    }

    public function testAddressIsCheckedAgainBeforeTheRequestIsSent(): void
    {
        $policy = new class implements NetworkPolicyInterface {
            public function addressesFor(string $url): array
            {
                return ['127.0.0.1'];
            }

            public function allows(string $address): bool
            {
                return false;
            }
        };

        $this->expectException(FetchException::class);
        $this->expectExceptionMessage('Could not download');

        $this->fetcher($policy)->fetch(self::$server->url('/ok'));
    }

    public function testTotalTimeLimitAppliesWithAPolicy(): void
    {
        $started = microtime(true);

        try {
            $this->fetcher($this->loopbackOnly(), 2)->fetch(self::$server->url('/drip'));
            self::fail('A dripping response must hit the total time limit.');
        } catch (FetchException) {
        }

        self::assertLessThan(4.5, microtime(true) - $started);
    }

    private function fetcher(NetworkPolicyInterface $policy, int $timeout = 5): HtmlProviderInterface
    {
        return (new PageFetcherFactory())->create(new ByteSize(1_000_000), $timeout, $policy);
    }

    private function loopbackOnly(): NetworkPolicyInterface
    {
        return new class implements NetworkPolicyInterface {
            public function addressesFor(string $url): array
            {
                $host = (string) parse_url($url, PHP_URL_HOST);

                if ($host !== '127.0.0.1' && $host !== 'pinned.invalid') {
                    throw new FetchException('Refused ' . $host);
                }

                return ['127.0.0.1'];
            }

            public function allows(string $address): bool
            {
                return $address === '127.0.0.1';
            }
        };
    }
}
