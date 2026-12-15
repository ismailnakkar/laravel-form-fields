<?php

declare(strict_types=1);

namespace FormFields;

use Illuminate\Contracts\Support\MessageBag;
use Illuminate\View\ComponentAttributeBag;
use InvalidArgumentException;

/**
 * A field's refusal, read once from the error bag a refused submit flashed back, and the ids that tie the field to the
 * lines that describe it: `{id}-error` for its error line, `{id}-hint` for its hint.
 */
final readonly class FieldError
{
    /** The bag a form's errors land in when it names none, as Laravel's `ViewErrorBag` files them. */
    public const string DEFAULT_BAG = 'default';

    /** The suffix of the error line's id. */
    private const string LINE_SUFFIX = '-error';

    /** The suffix of the hint's id. */
    private const string HINT_SUFFIX = '-hint';

    public function __construct(
        /** The dotted key the error is filed under (`rates.US`). */
        public string $key,
        /** The control's id: its error line's and hint's ids are made from it. */
        public string $id,
        /** Null when the field was not refused. */
        public ?string $message,
    ) {}

    /**
     * The field's error in the shared error bag, as `ShareErrorsFromSession` (or a test's `withViewErrors()`) left it:
     * its own first, then, for an array field, its first item's (`tags.*`).
     *
     * @param  string  $name  brackets or dots (`rates[US]`, `settings.min`, `urls.2`)
     * @param  string|null  $id  the control's id; when null the key as an id (`rates-US`), after a named bag's name
     *                           (`invite-email`) so two forms sharing a field name never share an id
     * @param  string|MessageBag  $bag  a named error bag, or a form's own messages in place of the shared bag
     */
    public static function of(string $name, ?string $id = null, string|MessageBag $bag = self::DEFAULT_BAG): self
    {
        $field = FieldName::of($name);
        $messages = Messages::of($bag);
        $message = $messages?->first($field->key) ?: $messages?->first("{$field->key}.*");

        return new self(
            $field->key,
            $id ?? (is_string($bag) && $bag !== self::DEFAULT_BAG ? "{$bag}-" : '') . $field->id(),
            is_string($message) && $message !== '' ? $message : null,
        );
    }

    public function refused(): bool
    {
        return $this->message !== null;
    }

    public function lineId(): string
    {
        return $this->id . self::LINE_SUFFIX;
    }

    public function hintId(): string
    {
        return $this->id . self::HINT_SUFFIX;
    }

    /**
     * What describes the control, in GOV.UK's order: the ids given, then its hint when it has one, then its error line
     * when refused, each once; null for none. A null or empty id is skipped.
     */
    public function describedBy(bool $hinted = false, ?string ...$ids): ?string
    {
        return Marks::idList(array_values(array_filter(
            [...$ids, $hinted ? $this->hintId() : null, $this->refused() ? $this->lineId() : null],
            static fn (?string $id): bool => $id !== null && $id !== '',
        )));
    }

    /**
     * A radio group's container (its `<fieldset>`): `role="radiogroup"`, where ARIA takes `aria-invalid` as a radio
     * cannot, then the marks, then the caller's attributes (its `role` and `aria-invalid` dropped, its
     * `aria-describedby` ids joined to the list).
     */
    public function radioGroupAttributes(ComponentAttributeBag $attributes = new ComponentAttributeBag, bool $hinted = false): ComponentAttributeBag
    {
        return Marks::apply($this, ['role' => 'radiogroup'], [], $attributes, $hinted);
    }

    /**
     * The error line's attributes: its id, then the caller's. The line never takes `role="alert"`: the refused control
     * names it in `aria-describedby`, so a screen reader reads it there, and an alert would say it a second time.
     *
     * @throws InvalidArgumentException for a caller's `role="alert"`
     */
    public function lineAttributes(ComponentAttributeBag $attributes = new ComponentAttributeBag): ComponentAttributeBag
    {
        if ($attributes->get('role') === 'alert') {
            throw new InvalidArgumentException("The error line of [{$this->key}] takes no role=\"alert\": its control's aria-describedby reads it.");
        }

        return new ComponentAttributeBag(['id' => e($this->lineId()), ...$attributes->except('id')->getAttributes()]);
    }
}
