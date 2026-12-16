<?php

declare(strict_types=1);

namespace FormFields\View;

use Illuminate\Support\Arr;
use Illuminate\View\ComponentAttributeBag;
use InvalidArgumentException;

/**
 * A component's outer element, for layout only (GOV.UK Frontend's `formGroup` classes and attributes): the package's
 * classes first, the caller's joined after them, then the caller's other attributes. An `id`, a `role` or an `aria-*`
 * is the control's or the fieldset's, never the wrapper's, and throws.
 *
 * @internal
 */
final class Wrapper
{
    private const array REFUSED = ['id', 'role'];

    private const string ARIA = 'aria-';

    /**
     * @param  array<string, mixed>|ComponentAttributeBag  $wrapper  the caller's, values raw
     * @param  array<array-key, bool|int|string>  $classes  the package's, as `@class` takes them
     *
     * @throws InvalidArgumentException for an `id`, a `role` or an `aria-*`
     */
    public static function attributes(array|ComponentAttributeBag $wrapper, array $classes): ComponentAttributeBag
    {
        /** @var array<string, mixed> $given */
        $given = $wrapper instanceof ComponentAttributeBag ? $wrapper->getAttributes() : $wrapper;

        foreach (array_keys($given) as $name) {
            if (in_array($name, self::REFUSED, true) || str_starts_with((string)$name, self::ARIA)) {
                throw new InvalidArgumentException("A wrapper takes no [{$name}]: it is for layout, and [{$name}] belongs to the control or its fieldset.");
            }
        }

        $callerClass = $given['class'] ?? null;
        $class = implode(' ', array_filter([Arr::toCssClasses($classes), is_string($callerClass) ? e($callerClass) : null]));
        $others = array_map(
            static fn (mixed $value): mixed => is_string($value) ? e($value) : $value,
            Arr::except($given, 'class'),
        );

        return new ComponentAttributeBag(['class' => $class, ...$others]);
    }
}
