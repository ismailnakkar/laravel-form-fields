<?php

declare(strict_types=1);

namespace FormFields;

use Illuminate\Contracts\Support\MessageBag;
use InvalidArgumentException;

/**
 * The lines of a refused form's error summary, each a link to its field: one per refused field, in the bag's order,
 * saying what the field's error line says and linking the id its control takes, both read by `FieldError::of()`, so a
 * summary and a control built with the same defaults always meet.
 */
final class ErrorSummary
{
    private function __construct() {}

    /**
     * @param  string|MessageBag  $bag  a named error bag, or a form's own messages in place of the shared bag, as the
     *                                  form's controls take it
     * @param  array<string, string>  $ids  the ids of controls not built with the default one, by field name or key,
     *                                      brackets or dots: a control given its own `id`, a widget no `Control` builds
     *                                      (a captcha's), or a list drawn as one control (`tags[]`), which takes its
     *                                      items' errors (`tags.0`) as its line does. A radio group needs none: its
     *                                      first radio takes the field's id ({@see ControlType::takesPosition()})
     * @param  list<string>|null  $only  the fields to list, by name or key, brackets or dots, when forms share a bag:
     *                                   a list named takes its items (`tags` takes `tags.0`), as in `$ids`; a line is
     *                                   matched by its field, so a list drawn as one control goes whole with any of it
     * @param  list<string>|null  $except  the fields to leave out, named as in `$only`
     * @return list<SummaryEntry>
     *
     * @throws InvalidArgumentException when given both `$only` and `$except`
     */
    public static function of(
        string|MessageBag $bag = FieldError::DEFAULT_BAG,
        array $ids = [],
        ?array $only = null,
        ?array $except = null,
    ): array {
        if ($only !== null && $except !== null) {
            throw new InvalidArgumentException('An error summary takes `only` or `except`, not both.');
        }

        $ids = self::byKey($ids);
        $only = $only === null ? null : self::keys($only);
        $except = $except === null ? null : self::keys($except);
        $entries = [];
        /** @var list<array-key> $keys a bag's keys, in the order their messages were added */
        $keys = Messages::of($bag)?->keys() ?? [];

        foreach ($keys as $key) {
            $field = self::fieldOf((string)$key, $ids);

            if (isset($entries[$field])) {
                continue;
            }

            if (($only !== null && ! self::names($only, $field)) || ($except !== null && self::names($except, $field))) {
                continue;
            }

            $error = FieldError::of($field, $ids[$field] ?? null, $bag);

            if ($error->message !== null) {
                $entries[$field] = new SummaryEntry($error->key, $error->id, $error->message);
            }
        }

        return array_values($entries);
    }

    /**
     * The field a message is filed for: the nearest of its key and the lists above it that `$ids` names (`tags.0`
     * under `tags`), as that control's line reads its items; else the key itself, as a control of that key reads it.
     *
     * @param  array<string, string>  $ids
     */
    private static function fieldOf(string $key, array $ids): string
    {
        return self::nearest($key, $ids) ?? $key;
    }

    /**
     * Whether a line's field is named: itself, a list above it (`tags` names `tags.0`), or an item of it, a list drawn
     * as one control being one form's (`tags.0` names `tags` under `ids: ['tags[]' => 'tags']`), so its line, which
     * reads all its items, is kept or left out whole.
     *
     * @param  array<string, true>  $named  by dotted key
     */
    private static function names(array $named, string $field): bool
    {
        if (self::nearest($field, $named) !== null) {
            return true;
        }

        foreach (array_keys($named) as $key) {
            if (str_starts_with($key, "{$field}.")) {
                return true;
            }
        }

        return false;
    }

    /**
     * The nearest of a key and the lists above it that a map names, or null for none.
     *
     * @param  array<string, mixed>  $named  by dotted key
     */
    private static function nearest(string $key, array $named): ?string
    {
        $field = $key;

        while (! array_key_exists($field, $named)) {
            $dot = strrpos($field, '.');

            if ($dot === false) {
                return null;
            }

            $field = substr($field, 0, $dot);
        }

        return $field;
    }

    /**
     * @param  list<string>  $names  by name, brackets or dots
     * @return array<string, true> by dotted key
     */
    private static function keys(array $names): array
    {
        $keys = [];

        foreach ($names as $name) {
            $keys[FieldName::of($name)->key] = true;
        }

        return $keys;
    }

    /**
     * @param  array<string, string>  $ids  by name, brackets or dots
     * @return array<string, string> by dotted key
     */
    private static function byKey(array $ids): array
    {
        $byKey = [];

        foreach ($ids as $name => $id) {
            $byKey[FieldName::of((string)$name)->key] = $id;
        }

        return $byKey;
    }
}
