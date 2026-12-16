<?php

declare(strict_types=1);

namespace FormFields\View\Components;

use Closure;
use FormFields\Control;
use FormFields\ControlType;
use FormFields\Element;
use FormFields\FieldError;
use FormFields\View\Slot;
use FormFields\View\Wrapper;
use Illuminate\Contracts\Support\MessageBag;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Illuminate\View\ComponentAttributeBag;
use InvalidArgumentException;
use LogicException;
use Stringable;

/**
 * `<x-form-fields::field>`: an input, a select or a textarea under its label, in GOV.UK's order: the label, the hint,
 * the error line, then the control, between its prefix and suffix when it has them. The control is the package's
 * `Control`; the caller's attributes go on it, after its own.
 */
final class Field extends Component
{
    /** @var view-string */
    private const string VIEW = 'form-fields::components.field';

    /** What a one-time code's control asks the browser for, unless the caller names its own `autocomplete`. */
    private const string ONE_TIME_CODE = 'one-time-code';

    public readonly Control $field;

    /** The outer `<div>`'s attributes: `ff-field`, `ff-field--error` when refused, then the caller's wrapper. */
    public readonly ComponentAttributeBag $wrapperAttributes;

    /**
     * @param  string  $name  as posted, brackets or dots ({@see Control::of()})
     * @param  string|null  $label  the label's text; a `label` slot in its place takes markup
     * @param  bool  $labelHidden  the label read by a screen reader only (`ff-visually-hidden`): a search box whose
     *                             button or placeholder says what it is
     * @param  ControlType|string  $type  an input's type, `select` or `textarea`; never a checkbox or a radio
     *                                    (`<x-form-fields::checkbox>`, `<x-form-fields::radios>`), nor a type no refusal
     *                                    marks (hidden, a button)
     * @param  array<array-key, string|Stringable>  $options  a select's labels by value; a default slot in their place
     *                                                        holds options of the page's own
     * @param  ComponentAttributeBag|null  $control  a package's attributes for the `<input>` (laravel-settings'
     *                                               `FieldData::inputAttributes()`)
     * @param  array<string, mixed>|ComponentAttributeBag  $wrapper  the outer element's attributes, for layout only: classes
     *                                                               joined after the package's; an `id`, `role` or `aria-*` throws
     *
     * @throws InvalidArgumentException for a type the field does not draw, a wrapper's `id`, `role` or `aria-*`, or as
     *                                  `Control::of()` throws
     */
    public function __construct(
        string $name,
        public readonly ?string $label = null,
        public readonly bool $labelHidden = false,
        ?string $id = null,
        ControlType|string $type = ControlType::text,
        mixed $value = null,
        array $options = [],
        ?string $blank = null,
        string|MessageBag $bag = FieldError::DEFAULT_BAG,
        ?string $key = null,
        bool $readsError = true,
        bool $refills = true,
        public readonly bool $oneTimeCode = false,
        ?ComponentAttributeBag $control = null,
        array|ComponentAttributeBag $wrapper = [],
    ) {
        $this->field = Control::of(
            name: $name,
            id: $id,
            type: $type,
            value: $value,
            options: $options,
            blank: $blank,
            bag: $bag,
            key: $key,
            readsError: $readsError,
            refills: $refills,
            oneTimeCode: $oneTimeCode,
            control: $control,
        );

        if (! self::draws($this->field->type)) {
            throw new InvalidArgumentException("[{$this->field->name->key}] is a {$this->field->type->value}: a field draws an input, a select or a textarea that a refusal marks.");
        }

        $this->wrapperAttributes = Wrapper::attributes($wrapper, ['ff-field', 'ff-field--error' => $this->field->error->refused()]);
    }

    /**
     * The control's class: `ff-input` on an input HTML applies `readonly` to ({@see ControlType::takesReadOnly()}), so
     * an app's `.ff-input:read-only` never greys a file, a colour or a range, which `:read-only` always matches; those
     * are `ff-file`, `ff-color` and `ff-range`.
     */
    private function controlClass(): string
    {
        $type = $this->field->type;

        return match ($type->element()) {
            Element::select   => 'ff-select',
            Element::textarea => 'ff-textarea',
            Element::input    => $type->takesReadOnly() ? 'ff-input' : "ff-{$type->value}",
        };
    }

    /** The view, once the slots are known; a field given no label throws a `LogicException` as it renders. */
    public function render(): Closure
    {
        return function (array $data): View {
            if (! Slot::given($data['label'] ?? null)) {
                throw new LogicException("The field [{$this->field->name->key}] needs a label: a `label` prop or slot.");
            }

            $hinted = Slot::given($data['hint'] ?? null);
            $prefixed = Slot::given($data['prefix'] ?? null);
            $suffixed = Slot::given($data['suffix'] ?? null);

            return $this->factory()->make(self::VIEW, [
                'hinted'            => $hinted,
                'prefixed'          => $prefixed,
                'suffixed'          => $suffixed,
                'controlAttributes' => $this->field->attributes($this->callerAttributes(), $hinted),
            ]);
        };
    }

    private function callerAttributes(): ComponentAttributeBag
    {
        $attributes = $this->attributes->class($this->controlClass());

        return $this->oneTimeCode && ! $attributes->has('autocomplete')
            ? new ComponentAttributeBag([...$attributes->getAttributes(), 'autocomplete' => self::ONE_TIME_CODE])
            : $attributes;
    }

    /** An input, a select or a textarea that a refusal marks: never a checkbox, a radio, a hidden input or a button. */
    private static function draws(ControlType $type): bool
    {
        return $type->marksRefusal() && ! $type->checkable();
    }
}
