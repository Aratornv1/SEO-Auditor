<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Models;

final class Outcome
{
    public function __construct(
        public readonly Status $status,
        public readonly string $message,
        public readonly string $ruleName = '',
    ) {
    }

    public static function success(string $message): self
    {
        return new self(Status::Success, $message);
    }

    public static function warning(string $message): self
    {
        return new self(Status::Warning, $message);
    }

    public static function error(string $message): self
    {
        return new self(Status::Error, $message);
    }

    public function withRuleName(string $ruleName): self
    {
        return new self($this->status, $this->message, $ruleName);
    }
}
