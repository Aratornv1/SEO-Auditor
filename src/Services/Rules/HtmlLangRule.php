<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Rules;

use Aratornv1\SeoChecker\Interfaces\RuleInterface;
use Aratornv1\SeoChecker\Models\Outcome;
use Aratornv1\SeoChecker\Models\PageContext;
use Aratornv1\SeoChecker\Services\Support\Text;
use Aratornv1\SeoChecker\Services\Support\XPathHelper;

final class HtmlLangRule implements RuleInterface
{
    private const LANG_PATTERN = '/^[a-z]{2,3}(-[a-z0-9]{2,8})*$/i';

    public function getName(): string
    {
        return 'HTML lang';
    }

    public function check(PageContext $page): Outcome
    {
        $xpath = $page->xpath;

        $lang = trim(XPathHelper::stringValue($xpath, '/html/@lang'));

        if ($lang === '') {
            return Outcome::warning('The lang attribute on <html> is missing or empty');
        }

        if (preg_match(self::LANG_PATTERN, $lang) !== 1) {
            return Outcome::warning(sprintf(
                'Invalid value lang="%s" (expected, for example, "en" or "en-US")',
                Text::shorten($lang),
            ));
        }

        return Outcome::success(sprintf('The page language is set: lang="%s"', Text::shorten($lang)));
    }
}
