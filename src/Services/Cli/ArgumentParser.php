<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Cli;

use Aratornv1\SeoChecker\Exception\UsageException;
use Aratornv1\SeoChecker\Models\ByteSize;
use Aratornv1\SeoChecker\Models\CliOptions;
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

        $parsed = new ParsedArguments(ByteSize::default());
        $onlyUrlsLeft = false;

        for ($index = 0; $index < count($args); $index++) {
            $argument = $args[$index];

            if (!$onlyUrlsLeft && $argument === '--') {
                $onlyUrlsLeft = true;
                continue;
            }

            if ($onlyUrlsLeft || !str_starts_with($argument, '-')) {
                $parsed->addUrl($argument);
                continue;
            }

            if ($argument === '-h' || $argument === '--help') {
                return new CliOptions(url: '', maxSize: $parsed->maxSize, help: true);
            }

            $this->readOption($args, $index, $parsed);
        }

        return $this->createOptions($parsed);
    }

    /**
     * @param list<string> $args
     */
    public function requestsJson(array $args): bool
    {
        foreach ($args as $index => $argument) {
            if ($argument === '--') {
                return false;
            }

            if ($argument === '--format=json' || ($argument === '--format' && ($args[$index + 1] ?? '') === 'json')) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<string> $args
     *
     * @throws UsageException
     */
    private function readOption(array $args, int &$index, ParsedArguments $parsed): void
    {
        $argument = $args[$index];

        if (in_array($argument, self::FLAGS, true)) {
            $parsed->enable($argument);

            return;
        }

        if ($this->isValueOption($argument, '--max-size')) {
            $parsed->maxSize = $this->validator->maxSize($this->readOptionValue($args, $index, '--max-size'));

            return;
        }

        if ($this->isValueOption($argument, '--format')) {
            $parsed->format = $this->validator->format($this->readOptionValue($args, $index, '--format'));

            return;
        }

        throw new UsageException("Unknown option: {$argument}", true);
    }

    private function isValueOption(string $argument, string $name): bool
    {
        return $argument === $name || str_starts_with($argument, $name . '=');
    }

    /**
     * @throws UsageException
     */
    private function createOptions(ParsedArguments $parsed): CliOptions
    {
        $url = $parsed->url() ?? throw new UsageException('', true);

        return new CliOptions(
            url: $this->addDefaultScheme($url),
            maxSize: $parsed->maxSize,
            format: $parsed->format,
            strict: $parsed->isEnabled('--strict'),
            withExtraRules: $parsed->isEnabled('--extra-rules'),
            useEmoji: !$parsed->isEnabled('--no-emoji'),
            useColor: !$parsed->isEnabled('--no-color'),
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
