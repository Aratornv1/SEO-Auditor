<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Cli;

use Aratornv1\SeoChecker\Exception\UsageException;
use Aratornv1\SeoChecker\Models\ByteSize;
use Aratornv1\SeoChecker\Models\CliOptions;
use Aratornv1\SeoChecker\Models\OutputFormat;
use Aratornv1\SeoChecker\Services\Http\AbstractPageFetcher;
use Aratornv1\SeoChecker\Validation\OptionValidator;

/**
 * Turns the command line arguments into CliOptions.
 */
final class ArgumentParser
{
    public function __construct(
        private readonly OptionValidator $validator = new OptionValidator(),
    ) {
    }

    /**
     * @param list<string> $args command line arguments without the script name
     *
     * @throws UsageException
     */
    public function parse(array $args): CliOptions
    {
        $url = null;
        $maxSize = new ByteSize(AbstractPageFetcher::DEFAULT_MAX_BYTES);
        $format = OutputFormat::Text;
        $strict = false;
        $withExtraRules = false;
        $useEmoji = true;
        $useColor = true;
        $onlyUrlsLeft = false;

        // Walk through the CLI arguments: anything that is not an option is the URL,
        // options (--max-size, --format, ...) set the flags. A plain index loop is
        // used so "--max-size 3" can consume the next argument via $index++.
        for ($index = 0; $index < count($args); $index++) {
            $argument = $args[$index];

            // "--" ends option parsing, so a URL that starts with "-" can still be passed.
            if (!$onlyUrlsLeft && $argument === '--') {
                $onlyUrlsLeft = true;
                continue;
            }

            $isOption = !$onlyUrlsLeft && str_starts_with($argument, '-');

            if (!$isOption) {
                // A second positional argument is an error, not a silent override.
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

            switch ($argument) {
                case '-h':
                case '--help':
                    // Help wins over everything that follows it.
                    return new CliOptions(url: '', maxSize: $maxSize, help: true);
                case '--strict':
                    $strict = true;
                    break;
                case '--extra-rules':
                    $withExtraRules = true;
                    break;
                case '--no-emoji':
                    $useEmoji = false;
                    break;
                case '--no-color':
                    $useColor = false;
                    break;
                default:
                    throw new UsageException("Unknown option: {$argument}", true);
            }
        }

        if ($url === null) {
            throw new UsageException('', true);
        }

        return new CliOptions(
            url: $this->addDefaultScheme($url),
            maxSize: $maxSize,
            format: $format,
            strict: $strict,
            withExtraRules: $withExtraRules,
            useEmoji: $useEmoji,
            useColor: $useColor,
        );
    }

    /**
     * Reads the value of an option given as "--name=value" or "--name value".
     *
     * In the second form the next argument is consumed (via $index), unless it is
     * missing or is another option: then '' is returned and nothing is consumed.
     *
     * @param list<string> $args
     */
    private function readOptionValue(array $args, int &$index, string $name): string
    {
        if ($args[$index] !== $name) {
            return substr($args[$index], strlen($name . '='));
        }

        $next = $args[$index + 1] ?? '';

        // Do not swallow the next token when it is another option.
        if ($next === '' || str_starts_with($next, '-')) {
            return '';
        }

        $index++;

        return $next;
    }

    /**
     * Allows "example.com" without a scheme.
     */
    private function addDefaultScheme(string $url): string
    {
        return preg_match('#^[a-z][a-z0-9+.-]*://#i', $url) === 1 ? $url : 'https://' . $url;
    }
}
