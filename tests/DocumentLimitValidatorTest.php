<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Tests;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Models\ByteSize;
use Aratornv1\SeoChecker\Services\Analyzer;
use Aratornv1\SeoChecker\Tests\Support\StubHtmlProvider;
use Aratornv1\SeoChecker\Validation\DocumentLimitValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DocumentLimitValidatorTest extends TestCase
{
    private const URL = 'https://example.com';

    /**
     * @return iterable<string, array{DocumentLimitValidator, string}>
     */
    public static function rejectedProvider(): iterable
    {
        yield 'too large' => [new DocumentLimitValidator(maxHtmlSize: new ByteSize(5)), 'too large'];
        yield 'too much markup' => [new DocumentLimitValidator(maxMarkupCharacters: 2), 'too much markup'];
        yield 'not enough memory' => [new DocumentLimitValidator(freeMemory: static fn (): int => 10), 'free memory'];
    }

    #[DataProvider('rejectedProvider')]
    public function testPageOverALimitIsRejected(DocumentLimitValidator $validator, string $message): void
    {
        $this->expectException(FetchException::class);
        $this->expectExceptionMessage($message);

        $validator->assertCanBeParsed(self::URL, '<p a="b">text</p>');
    }

    public function testAnalyzerUsedAsALibraryRejectsAMarkupFlood(): void
    {
        $html = str_repeat('<br>', DocumentLimitValidator::MAX_MARKUP_CHARACTERS + 1);

        $this->expectException(FetchException::class);

        (new Analyzer(new StubHtmlProvider([self::URL => $html])))->analyze(self::URL);
    }
}
