<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Cli;

use Aratornv1\SeoChecker\Models\ExitCode;

final class OutOfMemoryGuard
{
    private const RESERVED_BYTES = 1_048_576;

    private string $reserve = '';

    private string $message = '';

    /** @var resource|null */
    private $stream = null;

    private bool $registered = false;

    /**
     * @param resource $stream
     */
    public function arm($stream, string $message): void
    {
        $this->stream = $stream;
        $this->message = $message;
        $this->reserve = str_repeat(' ', self::RESERVED_BYTES);

        if (!$this->registered) {
            register_shutdown_function($this->report(...));
            $this->registered = true;
        }
    }

    public function disarm(): void
    {
        $this->reserve = '';
    }

    private function report(): void
    {
        $armed = $this->reserve !== '';
        $this->reserve = '';
        $error = error_get_last();

        if (!$armed || $this->stream === null || !str_starts_with($error['message'] ?? '', 'Allowed memory size')) {
            return;
        }

        fwrite($this->stream, $this->message);

        exit(ExitCode::Internal->value);
    }
}
