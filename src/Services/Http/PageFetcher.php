<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Http;

use Aratornv1\SeoChecker\Exception\FetchException;
use Aratornv1\SeoChecker\Interfaces\HtmlProviderInterface;
use Aratornv1\SeoChecker\Interfaces\TransportInterface;
use Aratornv1\SeoChecker\Models\FetchedPage;
use Aratornv1\SeoChecker\Models\HttpResponse;
use Aratornv1\SeoChecker\Services\Support\Url;
use Aratornv1\SeoChecker\Validation\ResponseValidator;
use Aratornv1\SeoChecker\Validation\UrlValidator;

final class PageFetcher implements HtmlProviderInterface
{
    public function __construct(
        private readonly TransportInterface $transport,
        private readonly UrlValidator $urlValidator = new UrlValidator(),
        private readonly ResponseValidator $responseValidator = new ResponseValidator(),
    ) {
    }

    public function fetch(string $url): FetchedPage
    {
        $this->urlValidator->assertValid($url);

        $response = $this->transport->request($url);

        $finalUrl = $response->url !== '' ? Url::withoutCredentials($response->url) : $url;

        try {
            return $this->readPage($finalUrl, $response);
        } catch (FetchException $exception) {
            throw $exception->afterRedirect($url, $finalUrl);
        }
    }

    /**
     * @throws FetchException
     */
    private function readPage(string $url, HttpResponse $response): FetchedPage
    {
        $this->responseValidator->assertValid($url, $response);

        $html = Charset::toUtf8($response->body, $response->contentType);
        $this->responseValidator->assertNotEmpty($url, $html);

        return new FetchedPage($url, $html, $response->headers);
    }
}
