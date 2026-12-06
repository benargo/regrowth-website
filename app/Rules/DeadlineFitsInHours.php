<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Validates that a Raid-Helper deadline, given as a number of hours ("24")
 * or days ("3d"), converts to a number of hours no larger than PHP_INT_MAX.
 * Values in any other format pass.
 */
class DeadlineFitsInHours implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^(\d+)(d?)$/D', $value, $matches)) {
            return;
        }

        $number = filter_var(ltrim($matches[1], '0') ?: '0', FILTER_VALIDATE_INT);
        $limit = $matches[2] === 'd' ? intdiv(PHP_INT_MAX, 24) : PHP_INT_MAX;

        if ($number === false || $number > $limit) {
            $fail('The deadline is too large to convert to hours.');
        }
    }
}
