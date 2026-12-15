<?php

declare(strict_types=1);

namespace FormFields;

use Illuminate\View\ComponentAttributeBag;

/**
 * An element's attributes in one order: its own, then a package's, then `aria-invalid` and `aria-describedby`, then the
 * caller's. The bag prints its values raw, so the own and the package's are escaped here; the caller's come from a
 * Blade tag, which escaped them already.
 *
 * @internal
 */
final class Marks
{
    /** The marks the core owns, with the element's own attributes: a caller's are dropped (`aria-describedby` joins the list). */
    private const array MARKS = ['aria-invalid', 'aria-describedby'];

    /** A package's attributes never replace these, which tie the control to its label and lines. */
    private const array TIES = ['id', 'name', 'aria-invalid', 'aria-describedby'];

    /** Between the ids of `aria-describedby`: ARIA reads a space-separated list. */
    private const string SEPARATOR = ' ';

    /**
     * `aria-describedby` lists, in GOV.UK's order, the caller's own ids, then the hint when `$hinted`, then the error line
     * when refused.
     *
     * @param  array<string, string|true|null>  $own  raw; a null one is left out, and a caller's of the same name dropped
     * @param  array<string, mixed>  $package  raw
     */
    public static function apply(FieldError $error, array $own, array $package, ComponentAttributeBag $attributes, bool $hinted): ComponentAttributeBag
    {
        $package = array_diff_key($package, array_flip(self::TIES));
        $described = $attributes->get('aria-describedby');
        $callerIds = is_string($described) ? preg_split('/\s+/', $described, flags: PREG_SPLIT_NO_EMPTY) ?: [] : [];
        $ownIds = array_map(e(...), array_filter(
            [$hinted ? $error->hintId() : null, $error->refused() ? $error->lineId() : null],
            is_string(...),
        ));
        $caller = $attributes->except([...self::MARKS, ...array_keys($own)])->getAttributes();
        $class = self::joinedClass($package['class'] ?? null, $caller['class'] ?? null);

        return new ComponentAttributeBag(array_filter([
            ...array_map(self::escaped(...), $own),
            ...array_map(self::escaped(...), $package),
            'aria-invalid'     => $error->refused() ? 'true' : null,
            'aria-describedby' => self::idList([...$callerIds, ...$ownIds]),
            ...$caller,
            ...($class === null ? [] : ['class' => $class]),
        ], static fn (mixed $value): bool => $value !== null));
    }

    /** @param  list<string>  $ids */
    public static function idList(array $ids): ?string
    {
        $ids = array_values(array_unique($ids));

        return $ids === [] ? null : implode(self::SEPARATOR, $ids);
    }

    private static function escaped(mixed $value): mixed
    {
        return is_string($value) ? e($value) : $value;
    }

    private static function joinedClass(mixed $package, mixed $caller): ?string
    {
        $classes = array_filter([is_string($package) ? e($package) : null, is_string($caller) ? $caller : null]);

        return $classes === [] ? null : implode(' ', $classes);
    }
}
