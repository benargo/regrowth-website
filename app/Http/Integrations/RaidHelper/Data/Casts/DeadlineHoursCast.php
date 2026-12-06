<?php

namespace App\Http\Integrations\RaidHelper\Data\Casts;

use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;

final class DeadlineHoursCast implements Cast
{
    /**
     * Cast a Raid-Helper deadline to whole hours before the event.
     *
     * Accepts an integer, a numeric string ("24"), or a number of days
     * with a "d" suffix ("3d" is 72). Returns null for any other value,
     * and for a value whose hours exceed PHP_INT_MAX.
     */
    public function cast(DataProperty $property, mixed $value, array $properties, CreationContext $context): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (! is_string($value) || ! preg_match('/^(\d+)(d?)$/D', $value, $matches)) {
            return null;
        }

        $number = filter_var(ltrim($matches[1], '0') ?: '0', FILTER_VALIDATE_INT);

        if ($number === false) {
            return null;
        }

        if ($matches[2] !== 'd') {
            return $number;
        }

        return $number > intdiv(PHP_INT_MAX, 24) ? null : $number * 24;
    }
}
