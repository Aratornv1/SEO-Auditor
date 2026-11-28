<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Models;

/**
 * The outcome of one rule: a status and a message.
 *
 * It is a typed value object, so a rule cannot return an invalid status or
 * forget the message. The named constructors keep rule code short:
 * `return Outcome::error('...')`. A rule leaves the name empty; Analyzer adds
 * it with withRuleName(), and the report is built from those named copies.
 */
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

    /**
     * Returns a copy with the rule name; this object stays unchanged.
     */
    public function withRuleName(string $ruleName): self
    {
        return new self($this->status, $this->message, $ruleName);
    }
}
