<?php

namespace App\Rules;

use App\Support\RichText;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Limits a formatted text by the characters a reader sees, so that making a
 * word bold does not use up the space for the next one.
 */
class RichTextMax implements ValidationRule
{
    /**
     * How much larger than the text the HTML around it may be. Generous for
     * anything typed, and still an upper bound on what gets stored.
     */
    private const int MARKUP_FACTOR = 10;

    public function __construct(private readonly int $max) {}

    /**
     * @param  Closure(string, string|null=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value)
            && strlen($value) <= $this->max * self::MARKUP_FACTOR
            && mb_strlen(RichText::text($value)) <= $this->max) {
            return;
        }

        $fail('validation.max.string')->translate(['max' => $this->max]);
    }
}
