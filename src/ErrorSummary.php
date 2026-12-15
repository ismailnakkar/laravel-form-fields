<?php

declare(strict_types=1);

namespace FormFields;

use Illuminate\Contracts\Support\MessageBag;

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
     * @return list<SummaryEntry>
     */
    public static function of(string|MessageBag $bag = FieldError::DEFAULT_BAG, array $ids = []): array
    {
        $ids = self::byKey($ids);
        $entries = [];
        /** @var list<array-key> $keys a bag's keys, in the order their messages were added */
        $keys = Messages::of($bag)?->keys() ?? [];

        foreach ($keys as $key) {
            $field = self::fieldOf((string)$key, $ids);

            if (isset($entries[$field])) {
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
        $field = $key;

        while (! isset($ids[$field])) {
            $dot = strrpos($field, '.');

            if ($dot === false) {
                return $key;
            }

            $field = substr($field, 0, $dot);
        }

        return $field;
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
