<?php

declare(strict_types=1);

namespace FormFields\View\Components;

use FormFields\Control;
use FormFields\ControlType;
use FormFields\FieldError;
use Illuminate\Contracts\Support\MessageBag;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * `<x-form-fields::radio>`: one radio alone, `class="ff-radios__input"`, for an `<x-form-fields::radios>` whose slot
 * lays its radios out itself (cards, a choice with parts); its label is the page's. Its id is its place in the group,
 * GOV.UK's (the first the field's, the next `{id}-2`), ticked as a refused submit left it. A radio is never marked
 * refused: its group's fieldset is. The caller's attributes go on it.
 */
final class Radio extends Component
{
    /** @var view-string */
    private const string VIEW = 'form-fields::components.radio';

    public readonly Control $radio;

    /**
     * @param  int  $position  its place in its group, from 1
     * @param  mixed  $value  what it posts: a case as its value
     * @param  bool  $checked  ticked when no refused submit says otherwise
     * @param  string|null  $id  the field's id, as its group takes it
     * @param  string|MessageBag  $bag  its group's bag, whose name a default id starts with
     * @param  bool  $refills  false where old input is another form's (one dialog per row)
     */
    public function __construct(
        string $name,
        int $position,
        mixed $value,
        bool $checked = false,
        ?string $id = null,
        string|MessageBag $bag = FieldError::DEFAULT_BAG,
        ?string $key = null,
        bool $refills = true,
    ) {
        $this->radio = Control::of(
            name: $name,
            id: $id,
            position: $position,
            type: ControlType::radio,
            value: $value,
            checked: $checked,
            bag: $bag,
            key: $key,
            refills: $refills,
        );
    }

    public function render(): View
    {
        return $this->factory()->make(self::VIEW);
    }
}
