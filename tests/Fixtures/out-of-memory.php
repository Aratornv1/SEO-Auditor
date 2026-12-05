<?php

declare(strict_types=1);

use Aratornv1\SeoChecker\Interfaces\HtmlProviderInterface;
use Aratornv1\SeoChecker\Models\FetchedPage;
use Aratornv1\SeoChecker\Services\Cli\Cli;

require __DIR__ . '/../../vendor/autoload.php';

ini_set('display_errors', 'stderr');

$provider = new class implements HtmlProviderInterface {
    public function fetch(string $url): FetchedPage
    {
        return new FetchedPage($url, str_repeat('a', 64 * 1024 * 1024));
    }
};

exit((new Cli('', static fn (): HtmlProviderInterface => $provider))->run(array_slice($argv ?? [], 1)));
