<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Rules;

use Aratornv1\SeoChecker\Interfaces\RuleInterface;
use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Services\Parsing\WordCounter;
use Aratornv1\SeoChecker\Services\Support\Text;
use DOMXPath;

/**
 * Checks that the page has enough visible text.
 *
 * Pages with very little text ("thin content") rarely rank well: search
 * engines have nothing to understand the topic from. Text inside <script>,
 * <style>, <noscript> and <template> is not visible and is not counted.
 */
final class WordCountRule implements RuleInterface
{
    /**
     * The threshold is injected so the rule stays configurable without
     * modification (Open/Closed Principle).
     */
    public function __construct(
        private readonly int $minWords = 300,
        private readonly WordCounter $counter = new WordCounter(),
    ) {
    }

    public function getName(): string
    {
        return 'Word count';
    }

    public function check(DOMXPath $xpath): Outcome
    {
        $count = $this->counter->count($xpath);

        if ($count < $this->minWords) {
            return Outcome::warning(sprintf(
                'Not enough text on the page (%s, at least %d recommended)',
                $this->formatWordCount($count),
                $this->minWords,
            ));
        }

        return Outcome::success(sprintf('Enough text (%s)', $this->formatWordCount($count)));
    }

    private function formatWordCount(int $count): string
    {
        return $count . ' ' . Text::plural($count, 'word', 'words');
    }
}
