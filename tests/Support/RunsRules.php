<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Tests\Support;

use Aratornv1\SeoChecker\Interfaces\RuleInterface;
use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Models\PageContext;
use Aratornv1\SeoChecker\Services\XPathFactory;

trait RunsRules
{
    /**
     * @param array<string, list<string>> $headers
     */
    private function runRule(
        RuleInterface $rule,
        string $html,
        string $url = 'https://example.com',
        array $headers = [],
    ): Outcome {
        return $rule->check(new PageContext($url, (new XPathFactory())->create($html), $headers));
    }

    private function assertStatus(RuleInterface $rule, string $html, string $expected): void
    {
        $result = $this->runRule($rule, $html);

        self::assertSame($expected, $result->status->value, 'Unexpected status, message: ' . $result->message);
        self::assertNotSame('', $result->message);
    }
}
