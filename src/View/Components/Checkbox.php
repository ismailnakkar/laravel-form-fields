<?php

declare(strict_types=1);

namespace FormFields\View\Components;

use Closure;
use FormFields\Control;
use FormFields\ControlType;
use FormFields\FieldError;
use FormFields\View\Slot;
use FormFields\View\Wrapper;
use Illuminate\Contracts\Support\MessageBag;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Illuminate\View\ComponentAttributeBag;
use InvalidArgumentException;
use LogicException;

/**
 * `<x-form-fields::checkbox>`: one box with its label beside it, GOV.UK's single checkbox: the error line above, then
 * the box, its label and its hint. A hidden `0` before the box posts when it is left unticked, so an untick is saved;
 * it is written as plain markup, never as a `hidden` control, which would refill the ticked box's value. The caller's
 * attributes go on the box.
 */
final class Checkbox extends Component
{
    /** @var view-string */
    private const string VIEW = 'form-fields::components.checkbox';

    /** What the hidden input posts for a box left unticked. */
    private const string UNTICKED = '0';

    /** The box's attributes the hidden input shares, so it posts with the box or not at all. */
    private const array SHARED_WITH_UNTICK = ['form', 'disabled'];

    public readonly Control $field;

    /** The outer `<div>`'s attributes: `ff-field ff-field--checkbox`, `ff-field--error` when refused, then the wrapper. */
    public readonly ComponentAttributeBag $wrapperAttributes;

    /** Whether the hidden `0` is drawn before the box. */
    public readonly bool $postsUntick;

    /**
     * @param  string  $name  as posted, brackets or dots ({@see Control::of()})
     * @param  string|null  $label  the label's text; a `label` slot in its place takes markup (a link to the terms)
     * @param  mixed  $value  what the ticked box posts
     * @param  bool  $checked  ticked when no refused submit says otherwise
     * @param  bool|null  $postsUntick  whether a hidden `0` posts for the box left unticked; by default yes, but for a
     *                                  list's box (`tags[]`), where a `0` would join the values ticked
     * @param  ComponentAttributeBag|null  $control  a package's attributes for the `<input>` (laravel-settings'
     *                                               `FieldData::inputAttributes()` of a toggle)
     * @param  array<string, mixed>|ComponentAttributeBag  $wrapper  the outer element's attributes, for layout only: classes
     *                                                               joined after the package's; an `id`, `role` or `aria-*` throws
     *
     * @throws InvalidArgumentException for a hidden `0` asked of a list's box, a package's type other than a checkbox,
     *                                  a wrapper's `id`, `role` or `aria-*`, or as `Control::of()` throws
     */
    public function __construct(
        string $name,
        public readonly ?string $label = null,
        ?string $id = null,
        mixed $value = '1',
        bool $checked = false,
        ?bool $postsUntick = null,
        string|MessageBag $bag = FieldError::DEFAULT_BAG,
        ?string $key = null,
        bool $readsError = true,
        bool $refills = true,
        ?ComponentAttributeBag $control = null,
        array|ComponentAttributeBag $wrapper = [],
    ) {
        $this->field = Control::of(
            name: $name,
            id: $id,
            type: ControlType::checkbox,
            value: $value,
            checked: $checked,
            bag: $bag,
            key: $key,
            readsError: $readsError,
            refills: $refills,
            control: $control,
        );

        if ($this->field->type !== ControlType::checkbox) {
            throw new InvalidArgumentException("[{$this->field->name->key}] is a {$this->field->type->value}, not a checkbox.");
        }

        $list = $this->field->name->isList();

        if ($list && $postsUntick === true) {
            throw new InvalidArgumentException("[{$this->field->name->posted}] is a list: a hidden " . self::UNTICKED . ' would join the values ticked.');
        }

        $this->postsUntick = $postsUntick ?? ! $list;
        $this->wrapperAttributes = Wrapper::attributes($wrapper, ['ff-field', 'ff-field--checkbox', 'ff-field--error' => $this->field->error->refused()]);
    }

    /** The view, once the slots are known; a box given no label throws a `LogicException` as it renders. */
    public function render(): Closure
    {
        return function (array $data): View {
            if (! Slot::given($data['label'] ?? null)) {
                throw new LogicException("The checkbox [{$this->field->name->key}] needs a label: a `label` prop or slot.");
            }

            $hinted = Slot::given($data['hint'] ?? null);
            $attributes = $this->attributes;

            return $this->factory()->make(self::VIEW, [
                'hinted'            => $hinted,
                'untickAttributes'  => $this->postsUntick ? $this->untickAttributes($attributes) : null,
                'controlAttributes' => $this->field->attributes($attributes->class('ff-checkbox__input'), $hinted),
            ]);
        };
    }

    /** The hidden `0`: the box's posted name, and its `form` and `disabled`, so a shut box posts no untick either. */
    private function untickAttributes(ComponentAttributeBag $attributes): ComponentAttributeBag
    {
        return new ComponentAttributeBag([
            'type'  => 'hidden',
            'name'  => e($this->field->name->posted),
            'value' => self::UNTICKED,
            ...$attributes->only(self::SHARED_WITH_UNTICK)->getAttributes(),
        ]);
    }
}
