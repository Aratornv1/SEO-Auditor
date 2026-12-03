<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Tests;

use Aratornv1\SeoChecker\Models\ExitCode;
use Aratornv1\SeoChecker\Services\Cli\Cli;
use PHPUnit\Framework\TestCase;

final class OutOfMemoryTest extends TestCase
{
    public function testJsonErrorIsPrintedWhenMemoryRunsOut(): void
    {
        [$code, $out] = $this->runWithLowMemory(['--format=json', 'https://example.com']);

        self::assertSame(ExitCode::Internal->value, $code);
        self::assertSame(
            ['url' => 'https://example.com', 'error' => Cli::OUT_OF_MEMORY],
            json_decode($out, true),
        );
    }

    public function testTextErrorGoesToStderrWhenMemoryRunsOut(): void
    {
        [$code, $out, $err] = $this->runWithLowMemory(['https://example.com']);

        self::assertSame(ExitCode::Internal->value, $code);
        self::assertSame('', $out);
        self::assertStringContainsString(Cli::OUT_OF_MEMORY, $err);
    }

    /**
     * @param list<string> $args
     *
     * @return array{int, string, string}
     */
    private function runWithLowMemory(array $args): array
    {
        $process = proc_open(
            [PHP_BINARY, '-d', 'memory_limit=32M', __DIR__ . '/Fixtures/out-of-memory.php', ...$args],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
        );
        self::assertIsResource($process);

        $out = (string) stream_get_contents($pipes[1]);
        $err = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), $out, $err];
    }
}
