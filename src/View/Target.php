<?php

declare(strict_types=1);

namespace FormFields\View;

use FormFields\Control;
use FormFields\FieldError;
use Illuminate\Contracts\Support\MessageBag;
use InvalidArgumentException;

/**
 * The field a label, a hint or an error line speaks for: a `Control` or a `FieldError` already made, else the error
 * read by name, id and bag, as the control built with the same arguments reads it, so their ids meet.
 *
 * @internal
 */
final class Target
{
    /** @throws InvalidArgumentException when given no name, control or error */
    public static function errorOf(?string $name, ?string $id, string|MessageBag $bag, ?string $key, ?Control $control, ?FieldError $error): FieldError
    {
        return ($control === null ? null : $control->error)
            ?? $error
            ?? FieldError::of($key ?? $name ?? throw new InvalidArgumentException('A label, a hint or an error line needs its field: a name, a control or an error.'), $id, $bag);
    }
}
