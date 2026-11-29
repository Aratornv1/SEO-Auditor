<?php

declare(strict_types=1);

namespace Aratornv1\SeoChecker\Services\Support;

use Aratornv1\SeoChecker\Models\Outcome;

final class LengthCheck
{
    private function __construct()
    {
    }

    public static function check(
        string $text,
        int $minLength,
        int $maxLength,
        string $label,
        string $tooLongNote = '',
    ): Outcome {
        $length = Text::length($text);

        if ($length < $minLength) {
            return Outcome::warning(sprintf(
                '%s is too short (%s, recommended %d–%d)',
                $label,
                Text::formatCharacterCount($length),
                $minLength,
                $maxLength,
            ));
        }

        if ($length > $maxLength) {
            return Outcome::warning(sprintf(
                '%s is too long (%s, recommended %d–%d)%s',
                $label,
                Text::formatCharacterCount($length),
                $minLength,
                $maxLength,
                $tooLongNote,
            ));
        }

        return Outcome::success(sprintf('%s has an optimal length (%s)', $label, Text::formatCharacterCount($length)));
    }
}
