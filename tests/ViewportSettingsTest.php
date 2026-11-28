<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Tests;

use Aratornv1\SeoChecker\Models\ViewportSettings;
use Aratornv1\SeoChecker\Services\Parsing\ViewportParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ViewportSettingsTest extends TestCase
{
    public function testNamesAndValuesIgnoreCaseAndSpaces(): void
    {
        $settings = new ViewportSettings([' Width ' => ' Device-Width ', 'User-Scalable' => 'NO']);

        self::assertTrue($settings->usesDeviceWidth());
        self::assertTrue($settings->blocksZoom());
    }

    public function testNumericDirectiveNameFromAPageDoesNotBreakParsing(): void
    {
        $settings = (new ViewportParser())->parse('1=2, width=device-width');

        self::assertTrue($settings->usesDeviceWidth());
    }

    public function testEmptySettingsUseNoDeviceWidthAndAllowZoom(): void
    {
        $settings = new ViewportSettings([]);

        self::assertFalse($settings->usesDeviceWidth());
        self::assertFalse($settings->blocksZoom());
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function maximumScaleProvider(): iterable
    {
        yield 'one locks the zoom' => ['1', true];
        yield 'below one locks the zoom' => ['0.5', true];
        yield 'above one allows zooming' => ['5', false];
        yield 'a non-numeric value is ignored' => ['yes', false];
    }

    #[DataProvider('maximumScaleProvider')]
    public function testMaximumScale(string $value, bool $blocksZoom): void
    {
        self::assertSame($blocksZoom, (new ViewportSettings(['maximum-scale' => $value]))->blocksZoom());
    }
}
