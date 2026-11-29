<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Tests;

use Aratornv1\SeoChecker\Services\Cli\ArgumentParser;
use PHPUnit\Framework\TestCase;
use ReflectionClassConstant;

final class HelpTextTest extends TestCase
{
    public function testEveryParserOptionIsDocumented(): void
    {
        $flags = (new ReflectionClassConstant(ArgumentParser::class, 'FLAGS'))->getValue();
        self::assertIsArray($flags);

        preg_match_all('/^\s+(?:-h, )?(--[a-z-]+)/m', $this->helpOutput(), $documented);

        self::assertEqualsCanonicalizing([...$flags, '--max-size', '--format', '--help'], $documented[1]);
    }

    private function helpOutput(): string
    {
        $command = [PHP_BINARY, dirname(__DIR__) . '/bin/seo-check', '--help'];
        $process = proc_open($command, [1 => ['pipe', 'w']], $pipes);
        self::assertIsResource($process);

        $output = (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        self::assertSame(0, proc_close($process));

        return $output;
    }
}
