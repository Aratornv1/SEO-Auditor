<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Tests\Support;

use Aratornv1\SeoChecker\Services\Support\XPathHelper;
use Aratornv1\SeoChecker\Services\XPathFactory;
use DOMAttr;
use DOMElement;
use DOMText;
use PHPUnit\Framework\TestCase;

final class XPathHelperTest extends TestCase
{
    private const HTML = '<html><body><p id="a">one</p><p>two</p></body></html>';

    public function testElementsReturnsOnlyElements(): void
    {
        $xpath = (new XPathFactory())->create(self::HTML);

        $elements = XPathHelper::elements($xpath, '//p | //p/@id | //p/text()');

        self::assertSame(
            ['p', 'p'],
            array_map(static fn (DOMElement $element): string => $element->nodeName, $elements),
        );
    }

    public function testNodesReturnsOnlyTheRequestedType(): void
    {
        $xpath = (new XPathFactory())->create(self::HTML);
        $everything = '//p | //p/@id | //p/text()';

        self::assertCount(1, XPathHelper::nodes($xpath, $everything, DOMAttr::class));
        self::assertCount(2, XPathHelper::nodes($xpath, $everything, DOMText::class));
    }

    public function testNoMatchGivesAnEmptyList(): void
    {
        $xpath = (new XPathFactory())->create(self::HTML);

        self::assertSame([], XPathHelper::elements($xpath, '//h1'));
    }

    public function testHasTokenExpressionMatchesAWholeTokenInAnyCase(): void
    {
        $xpath = (new XPathFactory())->create(
            '<link rel="Preload  STYLESHEET" href="a"><link rel="stylesheets" href="b"><link href="c">',
        );

        $found = XPathHelper::elements($xpath, '//link[' . XPathHelper::hasTokenExpression('@rel', 'stylesheet') . ']');

        self::assertSame(['a'], array_map(static fn (DOMElement $link): string => $link->getAttribute('href'), $found));
    }
}
