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
use Aratornv1\SeoChecker\Services\Http\PageFetcherFactory;
use Aratornv1\SeoChecker\Services\Support\OutputSanitizer;
use Aratornv1\SeoChecker\View\JsonView;
use Aratornv1\SeoChecker\View\ViewFactory;
use Closure;
use Throwable;

final class Cli
{
    public const OUT_OF_MEMORY = 'Not enough memory to analyse the page. '
        . 'Lower --max-size or raise memory_limit.';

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
        private readonly OutOfMemoryGuard $memoryGuard = new OutOfMemoryGuard(),
    ) {
        $this->providerFactory = $providerFactory ?? (new PageFetcherFactory())->create(...);
        $this->out = $out ?? STDOUT;
        $this->err = $err ?? STDERR;
    }

    /**
     * @param list<string> $args
     */
    public function run(array $args): int
    {
        try {
            return $this->execute($args)->value;
        } catch (Throwable $exception) {
            fwrite($this->err, OutputSanitizer::printable($this->describeUnexpected($exception)) . PHP_EOL);

            return ExitCode::Internal->value;
        }
    }

    /**
     * @param list<string> $args
     */
    private function execute(array $args): ExitCode
    {
        try {
            $options = $this->parser->parse($args);
        } catch (UsageException $exception) {
            return $this->parser->requestsJson($args)
                ? $this->reportUsageErrorAsJson($exception)
                : $this->reportUsageError($exception);
        }

        if ($options->help) {
            fwrite($this->out, $this->usage);

            return ExitCode::Ok;
        }

        return $this->runAudit($options);
    }

    private function runAudit(CliOptions $options): ExitCode
    {
        $view = $this->viewFactory->create($options, $this->colorAllowed);
        $this->memoryGuard->arm($this->errorStream($options), $view->renderError($options->url, self::OUT_OF_MEMORY));

        try {
            $htmlProvider = ($this->providerFactory)($options->maxSize);
            $analyzer = $this->analyzerFactory->create($htmlProvider, $options->withExtraRules);
            $report = $analyzer->analyze($options->url);

            fwrite($this->out, $view->render($report));

            return $this->exitCodes->resolve($report->results, $options->strict);
        } catch (Throwable $exception) {
            return $this->reportAuditError($options, $view, $exception);
        } finally {
            $this->memoryGuard->disarm();
        }
    }

    private function reportAuditError(
        CliOptions $options,
        ViewInterface $view,
        Throwable $exception,
    ): ExitCode {
        if ($exception instanceof FetchException) {
            return $this->reportFailure($options, $view, $exception->getMessage(), ExitCode::Usage);
        }

        return $this->reportFailure($options, $view, $this->describeUnexpected($exception), ExitCode::Internal);
    }

    private function describeUnexpected(Throwable $exception): string
    {
        return 'Unexpected error: ' . $exception->getMessage();
    }

    private function reportFailure(
        CliOptions $options,
        ViewInterface $view,
        string $message,
        ExitCode $exitCode,
    ): ExitCode {
        fwrite($this->errorStream($options), $view->renderError($options->url, $message));

        return $exitCode;
    }

    /**
     * @return resource
     */
    private function errorStream(CliOptions $options)
    {
        return $options->isJson() ? $this->out : $this->err;
    }

    private function reportUsageErrorAsJson(UsageException $exception): ExitCode
    {
        $message = $exception->getMessage() !== '' ? $exception->getMessage() : 'No URL to check.';
        fwrite($this->out, (new JsonView())->renderError('', $message));

        return ExitCode::Usage;
    }

    private function reportUsageError(UsageException $exception): ExitCode
    {
        if ($exception->getMessage() !== '') {
            fwrite($this->err, OutputSanitizer::printable($exception->getMessage()) . PHP_EOL);
        }
        if ($exception->showUsage) {
            fwrite($this->out, $this->usage);
        }

        return ExitCode::Usage;
    }
}
