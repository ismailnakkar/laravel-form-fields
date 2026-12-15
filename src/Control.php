<?php

declare(strict_types=1);

namespace FormFields;

use Illuminate\Contracts\Support\MessageBag;
use Illuminate\Support\Facades\Request;
use Illuminate\View\ComponentAttributeBag;
use InvalidArgumentException;
use Stringable;

/**
 * A form control's core, built once from an app's field component: its posted name and id, its error, the text it
 * holds (old input first, where a refused submit should give it back), whether a checkbox or a radio is ticked and a
 * select's options. Its attributes tie it to its label, its error line and its hint; the markup around it, every class
 * and the line's look stay the app's.
 */
final readonly class Control
{
    /** A radio's first place in its group, the one whose id is the field's. */
    private const int FIRST_POSITION = 1;

    /** What HTML posts for a checkbox or a radio with no `value`. */
    private const string UNVALUED_CHOICE = 'on';

    /**
     * @param  string  $id  the label's `for`: its error's, or for a radio after the first `{id}-{position}`
     * @param  string|null  $value  what the control holds: an input's `value`, a textarea's text, a select's chosen
     *                              option; null for none
     * @param  bool  $checked  whether a checkbox or a radio is ticked; false for any other control
     * @param  list<Option>  $options  a select's options, the blank one first; empty for any other control
     * @param  array<string, mixed>  $package  a package's attributes for the `<input>`, raw
     */
    private function __construct(
        public FieldName $name,
        public ControlType $type,
        public FieldError $error,
        public string $id,
        public ?string $value,
        public bool $checked,
        public array $options,
        private array $package,
    ) {}

    /**
     * @param  string  $name  as posted, brackets or dots: `settings.min` posts as `settings[min]`
     * @param  string|null  $id  the field's id; the key as an id when null ({@see FieldError::of()})
     * @param  int|null  $position  a radio's place in its group, from 1 ({@see ControlType::takesPosition()}): the first
     *                              takes the field's id, the next `{id}-2`; required for a radio, null for any other type
     * @param  ControlType|string  $type  an input's type, `select` or `textarea`
     * @param  mixed  $value  the value the control shows when no refused submit gives one back: a case as its value,
     *                        a flag as `1` or `0`; anything that is no text (an array) shows none
     * @param  bool  $checked  whether a checkbox or a radio is ticked when no refused submit says otherwise
     * @param  array<array-key, string|Stringable>  $options  a select's labels by value
     * @param  string|null  $blank  a select's first option, of value '', labelled so
     * @param  string|MessageBag  $bag  a named error bag, or a form's own messages in place of the shared bag
     * @param  string|null  $key  the key its error and old input are filed under where the name does not give it:
     *                            one row of a `urls[]` list is `urls.2`
     * @param  bool  $readsError  false for a control no form refuses (a list's filter) or whose page says its errors
     *                            elsewhere: it is never marked refused, nor is a type that takes no mark
     *                            ({@see ControlType::marksRefusal()})
     * @param  bool  $refills  false where a refused submit's old input is another form's: on a page of one dialog per row
     *                         sharing field names, every row but the one whose form was refused; its value and its tick
     *                         are then the ones given
     * @param  bool  $oneTimeCode  never refilled: the code just refused would come back, and the next one be typed after it
     * @param  ComponentAttributeBag|null  $control  a package's attributes for the `<input>`, values raw (laravel-settings'
     *                                               `FieldData::inputAttributes()`): its `type` over `$type`, its
     *                                               `value` over `$value` and its `checked` over `$checked`, its other
     *                                               attributes under the caller's
     *
     * @throws InvalidArgumentException for a radio given no `position`, a `position` below 1 or given to a type that
     *                                  takes none, or `checked` given to a type that is never ticked
     */
    public static function of(
        string $name,
        ?string $id = null,
        ?int $position = null,
        ControlType|string $type = ControlType::text,
        mixed $value = null,
        bool $checked = false,
        array $options = [],
        ?string $blank = null,
        string|MessageBag $bag = FieldError::DEFAULT_BAG,
        ?string $key = null,
        bool $readsError = true,
        bool $refills = true,
        bool $oneTimeCode = false,
        ?ComponentAttributeBag $control = null,
    ): self {
        $posted = FieldName::of($name);
        $field = $key === null ? $posted : new FieldName(FieldName::of($key)->key, $posted->posted);
        $packageType = $control?->get('type');
        $type = is_string($packageType) ? ControlType::from($packageType) : $type;
        $type = is_string($type) ? ControlType::from($type) : $type;
        // As the bag prints a boolean attribute: present unless false or null.
        $packageChecked = $control?->get('checked');
        $checked = $packageChecked === null ? $checked : $packageChecked !== false;
        self::assertFits($field, $type, $position, $checked);

        $error = FieldError::of($field->key, $id, $bag);
        $error = $readsError && $type->marksRefusal() ? $error : new FieldError($error->key, $error->id, null);
        $refilled = $refills && ! $oneTimeCode;
        $given = TextValue::of($value);
        $text = $refilled && $type->refills() ? TextValue::of(Request::old($field->key, $given)) : $given;

        /** @var array<string, mixed> $package */
        $package = $control?->except(['type', 'checked'])->getAttributes() ?? [];
        $packageValue = TextValue::of($package['value'] ?? null);

        return new self(
            $field,
            $type,
            $error,
            self::idOf($error->id, $position),
            $text,
            $type->checkable() && ($refilled && self::hasOldInput() ? self::posted($field, $packageValue ?? $text) : $checked),
            $type === ControlType::select ? self::optionsOf($options, $blank, $text ?? '') : [],
            $package,
        );
    }

    /**
     * The control's attributes: `id`, an input's `type`, `name` as posted, an input's `value` and `checked` when ticked;
     * a package's; then `aria-invalid="true"` when refused and `aria-describedby` naming the caller's own ids, then its
     * hint, then its error line (GOV.UK's order); then the caller's other attributes. A caller's `id`, `type`, `name`,
     * `value`, `checked` and `aria-invalid` are dropped: they are the control's.
     *
     * @param  bool  $hinted  whether the view draws the hint (`{id}-hint`), which the control's own data cannot know
     */
    public function attributes(ComponentAttributeBag $attributes = new ComponentAttributeBag, bool $hinted = false): ComponentAttributeBag
    {
        $input = $this->type->element() === Element::input;

        return Marks::apply($this->error, [
            'id'      => $this->id,
            'type'    => $input ? $this->type->value : null,
            'name'    => $this->name->posted,
            'value'   => $input ? $this->value : null,
            'checked' => $this->checked ?: null,
        ], $this->package, $attributes, $hinted);
    }

    private static function assertFits(FieldName $field, ControlType $type, ?int $position, bool $checked): void
    {
        if ($position === null && $type->takesPosition()) {
            throw new InvalidArgumentException("[{$field->key}] is a {$type->value}, which needs its position in its group, from " . self::FIRST_POSITION . '.');
        }

        if ($position !== null && (! $type->takesPosition() || $position < self::FIRST_POSITION)) {
            throw new InvalidArgumentException("[{$field->key}] takes no position {$position}: only a radio does, from " . self::FIRST_POSITION . '.');
        }

        if ($checked && ! $type->checkable()) {
            throw new InvalidArgumentException("[{$field->key}] is a {$type->value}, which is never checked.");
        }
    }

    /** GOV.UK's radio ids: the first radio's is the field's, so a summary's link reaches it; the next `{id}-2`. */
    private static function idOf(string $fieldId, ?int $position): string
    {
        return $position === null || $position === self::FIRST_POSITION ? $fieldId : "{$fieldId}-{$position}";
    }

    /** Whether the request carries a refused submit's old input, of any field. */
    private static function hasOldInput(): bool
    {
        $old = Request::old();

        return is_array($old) && $old !== [];
    }

    /**
     * Whether the refused submit ticked a box of this value: its value posted under the key, or, for a list
     * (`tags[]`), among the values posted. A box left unticked posts nothing, so no value under its key is an untick,
     * whatever the default; a hidden `0` before a checkbox posts `0` in its place.
     */
    private static function posted(FieldName $field, ?string $value): bool
    {
        $own = $value ?? self::UNVALUED_CHOICE;
        $posted = Request::old($field->key);
        $choices = $field->isList() && is_array($posted) ? array_values($posted) : [$posted];

        return in_array($own, array_map(TextValue::of(...), $choices), true);
    }

    /**
     * @param  array<array-key, string|Stringable>  $options
     * @return list<Option>
     */
    private static function optionsOf(array $options, ?string $blank, string $selected): array
    {
        $all = $blank === null ? $options : ['' => $blank] + $options;

        return array_map(
            static fn (int|string $value, string|Stringable $label): Option => new Option((string)$value, (string)$label, (string)$value === $selected),
            array_keys($all),
            array_values($all),
        );
    }
}
