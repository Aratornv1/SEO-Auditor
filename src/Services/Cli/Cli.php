<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Cli;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Exception\UsageException;
use Aratornv1\SeoChecker\Interfaces\HtmlProviderInterface;
use Aratornv1\SeoChecker\Interfaces\ViewInterface;
use Aratornv1\SeoChecker\Models\ByteSize;
use Aratornv1\SeoChecker\Models\CliOptions;
use Aratornv1\SeoChecker\Models\ExitCode;
use Aratornv1\SeoChecker\Services\Http\CurlPageFetcher;
use Aratornv1\SeoChecker\Services\Http\StreamPageFetcher;
use Aratornv1\SeoChecker\View\ViewFactory;
use Closure;
use Throwable;

/**
 * Coordinates one command line run. Parsing, auditing, rendering and choosing
 * the exit code are each delegated to their own class.
 *
 * It never calls exit() and writes only to the streams it is given, so tests can
 * run it in-process with a stub HTML provider and in-memory streams.
 */
final class Cli
{
    /** @var Closure(ByteSize): HtmlProviderInterface builds the HTML source for a size limit */
    private readonly Closure $providerFactory;

    /** @var resource */
    private $out;

    /** @var resource */
    private $err;

    /**
     * @param string                                        $usage           help text, defined in bin/seo-check
     * @param Closure(ByteSize): HtmlProviderInterface|null $providerFactory receives the --max-size limit
     * @param resource|null                                 $out             report stream, STDOUT by default
     * @param resource|null                                 $err             error stream, STDERR by default
     * @param bool                                          $colorAllowed    false for no terminal or NO_COLOR
     */
    public function __construct(
        private readonly string $usage,
        ?Closure $providerFactory = null,
        $out = null,
        $err = null,
        private readonly bool $colorAllowed = false,
        private readonly ArgumentParser $parser = new ArgumentParser(),
        private readonly AnalyzerFactory $analyzerFactory = new AnalyzerFactory(),
        private readonly ViewFactory $viewFactory = new ViewFactory(),
        private readonly ExitCodeResolver $exitCodes = new ExitCodeResolver(),
    ) {
        // cURL is preferred; PHP streams are the fallback when the extension is missing.
        $this->providerFactory = $providerFactory
            ?? static fn (ByteSize $maxSize): HtmlProviderInterface => extension_loaded('curl')
                ? new CurlPageFetcher(maxSize: $maxSize)
                : new StreamPageFetcher(maxSize: $maxSize);
        $this->out = $out ?? STDOUT;
        $this->err = $err ?? STDERR;
    }

    /**
     * @param list<string> $args command line arguments without the script name
     *
     * @return int one of the ExitCode constants
     */
    public function run(array $args): int
    {
        try {
            $options = $this->parser->parse($args);
        } catch (UsageException $exception) {
            return $this->reportUsageError($exception);
        }

        if ($options->help) {
            fwrite($this->out, $this->usage);

            return ExitCode::OK;
        }

        return $this->runAudit($options);
    }

    private function runAudit(CliOptions $options): int
    {
        $view = $this->viewFactory->create($options, $this->colorAllowed);

        try {
            $htmlProvider = ($this->providerFactory)($options->maxSize);
            $analyzer = $this->analyzerFactory->create($htmlProvider, $options->withExtraRules);
            $results = $analyzer->analyze($options->url);

            fwrite($this->out, $view->render($options->url, $results));

            return $this->exitCodes->resolve($results, $options->strict);
        } catch (FetchException $exception) {
            return $this->reportFailure($options, $view, $exception->getMessage(), ExitCode::USAGE);
        } catch (Throwable $exception) {
            // The last line of defence: a bug anywhere in the audit becomes a short message, not a trace.
            $message = 'Unexpected error: ' . $exception->getMessage();

            return $this->reportFailure($options, $view, $message, ExitCode::INTERNAL);
        }
    }

    private function reportFailure(CliOptions $options, ViewInterface $view, string $message, int $exitCode): int
    {
        // In JSON mode stdout stays machine-readable, so the error is a JSON line there too.
        fwrite($options->isJson() ? $this->out : $this->err, $view->renderError($options->url, $message));

        return $exitCode;
    }

    private function reportUsageError(UsageException $exception): int
    {
        if ($exception->getMessage() !== '') {
            fwrite($this->err, $exception->getMessage() . PHP_EOL);
        }
        if ($exception->showUsage) {
            fwrite($this->out, $this->usage);
        }

        return ExitCode::USAGE;
    }
}
