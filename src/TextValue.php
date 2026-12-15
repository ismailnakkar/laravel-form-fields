<?php

declare(strict_types=1);

namespace FormFields;

use BackedEnum;
use Stringable;

/**
 * A value as the text a control holds: a case as its value, a flag as `1` or `0` (`(string) false` is '', which would
 * land on a blank option), a string, number or Stringable as text; null for anything else, such as an array a list's
 * `name[]` flashed back, which Blade's `e()` would refuse.
 *
 * @internal
 */
final class TextValue
{
    public static function of(mixed $value): ?string
    {
        return match (true) {
            $value instanceof BackedEnum                                                      => (string)$value->value,
            is_bool($value)                                                                   => $value ? '1' : '0',
            is_string($value), is_int($value), is_float($value), $value instanceof Stringable => (string)$value,
            default                                                                           => null,
        };
    }
}
