<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Exception;

use Aratornv1\SeoChecker\Services\Support\Text;
use RuntimeException;

final class FetchException extends RuntimeException
{
    public function afterRedirect(string $requestedUrl, string $failedUrl): self
    {
        if ($requestedUrl === $failedUrl) {
            return $this;
        }

        return new self(
            sprintf('%s (redirected from %s)', $this->getMessage(), Text::shorten($requestedUrl)),
            previous: $this,
        );
    }
}
