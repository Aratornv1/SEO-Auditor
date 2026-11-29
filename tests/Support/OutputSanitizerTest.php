<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Tests\Support;

use Aratornv1\SeoChecker\Services\Support\OutputSanitizer;
use PHPUnit\Framework\TestCase;

final class OutputSanitizerTest extends TestCase
{
    public function testPrintableReplacesEachRunOfControlCharactersWithOneSpace(): void
    {
        self::assertSame('a b [31m c', OutputSanitizer::printable("a\r\n\tb\x1B[31m\u{202E}\u{9B}c"));
    }

    public function testPrintableKeepsOrdinaryText(): void
    {
        self::assertSame('Привіт, світе ✅', OutputSanitizer::printable('Привіт, світе ✅'));
    }

    public function testJsonControlsAreEscapedAndStillDecodeToTheSameValue(): void
    {
        $value = "a\x7F\u{9B}\u{202E}b";
        $json = OutputSanitizer::escapeJsonControls(json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        self::assertMatchesRegularExpression('/^"a(?:\\\\u[0-9a-f]{4}){3}b"$/D', $json);
        self::assertSame($value, json_decode($json, flags: JSON_THROW_ON_ERROR));
    }
}
