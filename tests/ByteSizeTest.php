<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Tests;

use Aratornv1\SeoChecker\Models\ByteSize;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ByteSizeTest extends TestCase
{
    public function testConvertsMegabytesToBytesAndBack(): void
    {
        $size = ByteSize::fromMegabytes(0.5);

        self::assertSame(524_288, $size->bytes);
        self::assertSame(0.5, $size->megabytes());
    }

    public function testTinyPositiveSizeIsOneByte(): void
    {
        self::assertSame(1, ByteSize::fromMegabytes(0.0000001)->bytes);
    }

    public function testOnlyALargerAmountExceedsTheSize(): void
    {
        $size = new ByteSize(100);

        self::assertFalse($size->isExceededBy(100));
        self::assertTrue($size->isExceededBy(101));
    }

    /**
     * @return iterable<string, array{\Closure(): ByteSize}>
     */
    public static function invalidSizeProvider(): iterable
    {
        yield 'zero bytes' => [static fn (): ByteSize => new ByteSize(0)];
        yield 'negative bytes' => [static fn (): ByteSize => new ByteSize(-1)];
        yield 'zero megabytes' => [static fn (): ByteSize => ByteSize::fromMegabytes(0.0)];
        yield 'negative megabytes' => [static fn (): ByteSize => ByteSize::fromMegabytes(-2.0)];
    }

    /**
     * @param \Closure(): ByteSize $create
     */
    #[DataProvider('invalidSizeProvider')]
    public function testSizeThatIsNotPositiveCannotBeCreated(\Closure $create): void
    {
        $this->expectException(InvalidArgumentException::class);

        $create();
    }
}
