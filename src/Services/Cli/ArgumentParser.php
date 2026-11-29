<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Cli;

use Aratornv1\SeoChecker\Exception\UsageException;
use Aratornv1\SeoChecker\Models\ByteSize;
use Aratornv1\SeoChecker\Models\CliOptions;
use Aratornv1\SeoChecker\Models\OutputFormat;
use Aratornv1\SeoChecker\Services\Http\AbstractPageFetcher;
use Aratornv1\SeoChecker\Services\Support\Url;
use Aratornv1\SeoChecker\Validation\OptionValidator;
use Aratornv1\SeoChecker\Validation\UrlValidator;

final class ArgumentParser
{
    private const FLAGS = ['--strict', '--extra-rules', '--no-emoji', '--no-color'];

    public function __construct(
        private readonly OptionValidator $validator = new OptionValidator(),
    ) {
    }

    /**
     * @param list<string> $args
     *
     * @throws UsageException
     */
    public function parse(array $args): CliOptions
    {
        $this->rejectCredentials($args);

        $url = null;
        $maxSize = new ByteSize(AbstractPageFetcher::DEFAULT_MAX_BYTES);
        $format = OutputFormat::Text;
        $enabled = [];
        $onlyUrlsLeft = false;

        for ($index = 0; $index < count($args); $index++) {
            $argument = $args[$index];

            if (!$onlyUrlsLeft && $argument === '--') {
                $onlyUrlsLeft = true;
                continue;
            }

            $isOption = !$onlyUrlsLeft && str_starts_with($argument, '-');

            if (!$isOption) {
                if ($url !== null) {
                    throw new UsageException("Only one URL can be checked at a time (got: {$url} and {$argument}).");
                }
                $url = $argument;
                continue;
            }

            if ($argument === '--max-size' || str_starts_with($argument, '--max-size=')) {
                $maxSize = $this->validator->maxSize($this->readOptionValue($args, $index, '--max-size'));
                continue;
            }

            if ($argument === '--format' || str_starts_with($argument, '--format=')) {
                $format = $this->validator->format($this->readOptionValue($args, $index, '--format'));
                continue;
            }

            if (in_array($argument, self::FLAGS, true)) {
                $enabled[$argument] = true;
                continue;
            }

            if ($argument === '-h' || $argument === '--help') {
                return new CliOptions(url: '', maxSize: $maxSize, help: true);
            }

            throw new UsageException("Unknown option: {$argument}", true);
        }

        if ($url === null) {
            throw new UsageException('', true);
        }

        return new CliOptions(
            url: $this->addDefaultScheme($url),
            maxSize: $maxSize,
            format: $format,
            strict: isset($enabled['--strict']),
            withExtraRules: isset($enabled['--extra-rules']),
            useEmoji: !isset($enabled['--no-emoji']),
            useColor: !isset($enabled['--no-color']),
        );
    }

    /**
     * @param list<string> $args
     *
     * @throws UsageException
     */
    private function rejectCredentials(array $args): void
    {
        foreach ($args as $argument) {
            $isOptionWithValue = str_starts_with($argument, '-') && str_contains($argument, '=');
            $value = $isOptionWithValue ? explode('=', $argument, 2)[1] : $argument;

            if (Url::hasCredentials($value)) {
                throw new UsageException(UrlValidator::CREDENTIALS_REJECTED);
            }
        }
    }

    /**
     * @param list<string> $args
     */
    private function readOptionValue(array $args, int &$index, string $name): string
    {
        if ($args[$index] !== $name) {
            return substr($args[$index], strlen($name . '='));
        }

        $next = $args[$index + 1] ?? '';

        if ($next === '' || str_starts_with($next, '-')) {
            return '';
        }

        $index++;

        return $next;
    }

    private function addDefaultScheme(string $url): string
    {
        return preg_match('#^[a-z][a-z0-9+.-]*://#i', $url) === 1 ? $url : 'https://' . $url;
    }
}
