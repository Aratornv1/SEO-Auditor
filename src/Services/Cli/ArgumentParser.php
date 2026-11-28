<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Cli;

use Aratornv1\SeoChecker\Exception\UsageException;
use Aratornv1\SeoChecker\Models\CliOptions;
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
        $maxBytes = AbstractPageFetcher::DEFAULT_MAX_BYTES;
        $format = 'text';
        $strict = false;
        $extraRules = false;
        $useEmoji = true;
        $useColor = true;
        $optionsEnded = false;

        // Walk through the CLI arguments: anything that is not an option is the URL,
        // options (--max-size, --format, ...) set the flags. A plain index loop is
        // used so "--max-size 3" can consume the next argument via $i++.
        for ($i = 0; $i < count($args); $i++) {
            $arg = $args[$i];

            // "--" ends option parsing, so a URL that starts with "-" can still be passed.
            if (!$optionsEnded && $arg === '--') {
                $optionsEnded = true;
                continue;
            }

            $isOption = !$optionsEnded && str_starts_with($arg, '-');

            if (!$isOption) {
                // A second positional argument is an error, not a silent override.
                if ($url !== null) {
                    throw new UsageException("Only one URL can be checked at a time (got: {$url} and {$arg}).");
                }
                $url = $arg;
                continue;
            }

            if ($arg === '--max-size' || str_starts_with($arg, '--max-size=')) {
                $maxBytes = $this->validator->maxBytes($this->optionValue($args, $i, '--max-size'));
                continue;
            }

            if ($arg === '--format' || str_starts_with($arg, '--format=')) {
                $format = $this->validator->format($this->optionValue($args, $i, '--format'));
                continue;
            }

            switch ($arg) {
                case '-h':
                case '--help':
                    // Help wins over everything that follows it.
                    return new CliOptions(url: '', maxBytes: $maxBytes, help: true);
                case '--strict':
                    $strict = true;
                    break;
                case '--extra-rules':
                    $extraRules = true;
                    break;
                case '--no-emoji':
                    $useEmoji = false;
                    break;
                case '--no-color':
                    $useColor = false;
                    break;
                default:
                    throw new UsageException("Unknown option: {$arg}", true);
            }
        }

        if ($url === null) {
            throw new UsageException('', true);
        }

        return new CliOptions(
            url: $this->withScheme($url),
            maxBytes: $maxBytes,
            format: $format,
            strict: $strict,
            extraRules: $extraRules,
            useEmoji: $useEmoji,
            useColor: $useColor,
        );
    }

    /**
     * Reads the value of an option given as "--name=value" or "--name value".
     *
     * In the second form the next argument is consumed (via $i), unless it is
     * missing or is another option: then '' is returned and nothing is consumed.
     *
     * @param list<string> $args
     */
    private function optionValue(array $args, int &$i, string $name): string
    {
        if ($args[$i] !== $name) {
            return substr($args[$i], strlen($name . '='));
        }

        $next = $args[$i + 1] ?? '';

        // Do not swallow the next token when it is another option.
        if ($next === '' || str_starts_with($next, '-')) {
            return '';
        }

        $i++;

        return $next;
    }

    /**
     * Allows "example.com" without a scheme.
     */
    private function withScheme(string $url): string
    {
        return preg_match('#^[a-z][a-z0-9+.-]*://#i', $url) === 1 ? $url : 'https://' . $url;
    }
}
