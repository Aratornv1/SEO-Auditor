<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Tests\Support;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Interfaces\TransportInterface;
use Aratornv1\SeoChecker\Models\HttpResponse;
use Aratornv1\SeoChecker\Services\Http\Charset;
use Aratornv1\SeoChecker\Services\Http\PageFetcher;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CharsetTest extends TestCase
{
    private const TEXT = 'Привіт, світе';

    public function testUtf8IsLeftUntouched(): void
    {
        self::assertSame(self::TEXT, Charset::toUtf8(self::TEXT, 'text/html; charset=utf-8'));
        self::assertSame(self::TEXT, Charset::toUtf8(self::TEXT, 'text/html'));
        self::assertSame(self::TEXT, Charset::toUtf8(self::TEXT));
    }

    public function testConvertsByContentTypeHeader(): void
    {
        $cp1251 = mb_convert_encoding(self::TEXT, 'Windows-1251', 'UTF-8');

        self::assertSame(self::TEXT, Charset::toUtf8($cp1251, 'text/html; charset=windows-1251'));
        self::assertSame(self::TEXT, Charset::toUtf8($cp1251, 'text/html; charset="Windows-1251"'));
        self::assertSame(self::TEXT, Charset::toUtf8($cp1251, 'text/html;CHARSET=CP1251'));
    }

    public function testConvertsByMetaCharset(): void
    {
        $page = '<html><head><meta charset="windows-1251"><title>' . self::TEXT . '</title></head></html>';
        $cp1251 = mb_convert_encoding($page, 'Windows-1251', 'UTF-8');

        self::assertSame($page, Charset::toUtf8($cp1251, 'text/html'));
    }

    public function testConvertsByHttpEquivMeta(): void
    {
        $page = '<html><head><meta http-equiv="Content-Type" content="text/html; charset=koi8-r"><title>'
            . 'Привет, мир' . '</title></head></html>';
        $koi8 = mb_convert_encoding($page, 'KOI8-R', 'UTF-8');

        self::assertSame($page, Charset::toUtf8($koi8));
    }

    public function testHttpHeaderWinsOverMeta(): void
    {
        $page = '<meta charset="utf-8">' . self::TEXT;
        $cp1251 = mb_convert_encoding($page, 'Windows-1251', 'UTF-8');

        self::assertSame($page, Charset::toUtf8($cp1251, 'text/html; charset=windows-1251'));
    }

    public function testStripsUtf8Bom(): void
    {
        self::assertSame(self::TEXT, Charset::toUtf8("\xEF\xBB\xBF" . self::TEXT));
    }

    public function testConvertsUtf16WithBom(): void
    {
        $le = "\xFF\xFE" . mb_convert_encoding(self::TEXT, 'UTF-16LE', 'UTF-8');
        $be = "\xFE\xFF" . mb_convert_encoding(self::TEXT, 'UTF-16BE', 'UTF-8');

        self::assertSame(self::TEXT, Charset::toUtf8($le));
        self::assertSame(self::TEXT, Charset::toUtf8($be));
    }

    public function testLatin1LabelIsTreatedAsWindows1252(): void
    {
        self::assertSame('€ café', Charset::toUtf8("\x80 caf\xE9", 'text/html; charset=iso-8859-1'));
    }

    public function testUndeclaredInvalidUtf8FallsBackToWindows1252(): void
    {
        self::assertSame('café', Charset::toUtf8("caf\xE9"));
    }

    public function testUnknownCharsetLeavesBodyUnchanged(): void
    {
        self::assertSame('abc', Charset::toUtf8('abc', 'text/html; charset=x-made-up'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function nonTextCharsetProvider(): iterable
    {
        foreach (['BASE64', 'UUENCODE', 'HTML-ENTITIES', 'html', 'Quoted-Printable', '7bit', '8bit', 'UTF-7'] as $name) {
            yield $name => [$name];
        }
    }

    #[DataProvider('nonTextCharsetProvider')]
    public function testNonTextEncodingFromTheServerIsIgnored(string $charset): void
    {
        $page = '<title>' . self::TEXT . ' &amp; =41 +ADw-</title>';

        self::assertSame($page, Charset::toUtf8($page, "text/html; charset={$charset}"));
    }

    #[DataProvider('nonTextCharsetProvider')]
    public function testNonTextEncodingFromMetaIsIgnored(string $charset): void
    {
        $page = "<meta charset=\"{$charset}\"><title>" . self::TEXT . '</title>';

        self::assertSame($page, Charset::toUtf8($page));
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function textCharsetProvider(): iterable
    {
        yield 'koi8r' => ['koi8r', 'KOI8-R', 'Привет'];
        yield 'ibm866' => ['ibm866', 'CP866', 'Привет'];
        yield 'iso-8859-5' => ['iso-8859-5', 'ISO-8859-5', 'Привет'];
        yield 'shift_jis' => ['Shift_JIS', 'SJIS', '日本語'];
        yield 'euc-jp' => ['x-euc-jp', 'EUC-JP', '日本語'];
        yield 'gb2312' => ['gb2312', 'EUC-CN', '中文'];
        yield 'gbk' => ['GBK', 'CP936', '中文'];
        yield 'big5' => ['big5', 'BIG-5', '中文'];
        yield 'euc-kr' => ['euc-kr', 'EUC-KR', '한국어'];
    }

    #[DataProvider('textCharsetProvider')]
    public function testTextEncodingsAreStillConverted(string $label, string $encoding, string $text): void
    {
        $body = mb_convert_encoding($text, $encoding, 'UTF-8');

        self::assertSame($text, Charset::toUtf8($body, "text/html; charset={$label}"));
    }

    public function testUtf16DeclaredOnlyInMetaIsIgnored(): void
    {
        $page = '<meta charset="utf-16"><title>' . self::TEXT . '</title>';

        self::assertSame($page, Charset::toUtf8($page));
    }

    public function testPageThatIsEmptyAfterDecodingIsRejected(): void
    {
        $transport = new class implements TransportInterface {
            public function request(string $url): HttpResponse
            {
                return new HttpResponse("\xEF\xBB\xBF", 200, 'text/html');
            }
        };

        $this->expectException(FetchException::class);
        $this->expectExceptionMessage('Empty response');

        (new PageFetcher($transport))->fetch('https://example.com');
    }

    public function testCharsetFarBeyondSniffWindowIsIgnored(): void
    {
        $page = str_repeat(' ', 5000) . '<meta charset="windows-1251">' . self::TEXT;

        self::assertSame($page, Charset::toUtf8($page));
    }
}
