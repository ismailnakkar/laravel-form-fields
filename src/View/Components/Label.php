<?php

declare(strict_types=1);

namespace FormFields\View\Components;

use FormFields\Control;
use FormFields\FieldError;
use FormFields\View\Target;
use Illuminate\Contracts\Support\MessageBag;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use InvalidArgumentException;

/**
 * `<x-form-fields::label>`: a label for a widget the page composes itself, `for` the control's id: a `Control`'s (a
 * radio's by its place), else the id the control built with the same `name`, `id`, `bag` and `key` takes. Its text is
 * the slot; the caller's attributes go on it, a `for` of its own dropped.
 */
final class Label extends Component
{
    /** @var view-string */
    private const string VIEW = 'form-fields::components.label';

    /** The id the label is for. */
    public readonly string $for;

    /**
     * @param  bool  $hidden  read by a screen reader only (`ff-visually-hidden`)
     *
     * @throws InvalidArgumentException when given no name, control or error
     */
    public function __construct(
        ?string $name = null,
        ?string $id = null,
        string|MessageBag $bag = FieldError::DEFAULT_BAG,
        ?string $key = null,
        ?Control $control = null,
        ?FieldError $error = null,
        public readonly bool $hidden = false,
    ) {
        $this->for = $control->id ?? Target::errorOf($name, $id, $bag, $key, $control, $error)->id;
    }

    public function render(): View
    {
        return $this->factory()->make(self::VIEW);
    }
}
