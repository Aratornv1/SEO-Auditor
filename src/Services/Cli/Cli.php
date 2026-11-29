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
use Aratornv1\SeoChecker\Services\Support\Text;
use Aratornv1\SeoChecker\View\ViewFactory;
use Closure;
use Throwable;

final class Cli
{
    /** @var Closure(ByteSize): HtmlProviderInterface */
    private readonly Closure $providerFactory;

    /** @var resource */
    private $out;

    /** @var resource */
    private $err;

    /**
     * @param Closure(ByteSize): HtmlProviderInterface|null $providerFactory
     * @param resource|null $out
     * @param resource|null $err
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
        $this->providerFactory = $providerFactory
            ?? static fn (ByteSize $maxSize): HtmlProviderInterface => extension_loaded('curl')
                ? new CurlPageFetcher(maxSize: $maxSize)
                : new StreamPageFetcher(maxSize: $maxSize);
        $this->out = $out ?? STDOUT;
        $this->err = $err ?? STDERR;
    }

    /**
     * @param list<string> $args
     */
    public function run(array $args): int
    {
        try {
            return $this->execute($args);
        } catch (Throwable $exception) {
            fwrite($this->err, Text::printable($this->describeUnexpected($exception)) . PHP_EOL);

            return ExitCode::INTERNAL;
        }
    }

    /**
     * @param list<string> $args
     */
    private function execute(array $args): int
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
            $report = $analyzer->analyze($options->url);

            fwrite($this->out, $view->render($report));

            return $this->exitCodes->resolve($report->results, $options->strict);
        } catch (Throwable $exception) {
            return $this->reportAuditError($options, $view, $exception);
        }
    }

    private function reportAuditError(CliOptions $options, ViewInterface $view, Throwable $exception): int
    {
        if ($exception instanceof FetchException) {
            return $this->reportFailure($options, $view, $exception->getMessage(), ExitCode::USAGE);
        }

        return $this->reportFailure($options, $view, $this->describeUnexpected($exception), ExitCode::INTERNAL);
    }

    private function describeUnexpected(Throwable $exception): string
    {
        return 'Unexpected error: ' . $exception->getMessage();
    }

    private function reportFailure(CliOptions $options, ViewInterface $view, string $message, int $exitCode): int
    {
        fwrite($options->isJson() ? $this->out : $this->err, $view->renderError($options->url, $message));

        return $exitCode;
    }

    private function reportUsageError(UsageException $exception): int
    {
        if ($exception->getMessage() !== '') {
            fwrite($this->err, Text::printable($exception->getMessage()) . PHP_EOL);
        }
        if ($exception->showUsage) {
            fwrite($this->out, $this->usage);
        }

        return ExitCode::USAGE;
    }
}
