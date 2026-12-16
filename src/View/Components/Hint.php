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
 * `<x-form-fields::hint>`: a hint for a widget the page composes itself, `<div id="{id}-hint" class="ff-hint">`, the
 * id its control names in `aria-describedby` when built with `hinted: true`. Its text is the slot; the caller's
 * attributes (`aria-live`) go on it, an `id` of its own dropped.
 */
final class Hint extends Component
{
    /** @var view-string */
    private const string VIEW = 'form-fields::components.hint';

    public readonly FieldError $error;

    /** @throws InvalidArgumentException when given no name, control or error */
    public function __construct(
        ?string $name = null,
        ?string $id = null,
        string|MessageBag $bag = FieldError::DEFAULT_BAG,
        ?string $key = null,
        ?Control $control = null,
        ?FieldError $error = null,
    ) {
        $this->error = Target::errorOf($name, $id, $bag, $key, $control, $error);
    }

    public function render(): View
    {
        return $this->factory()->make(self::VIEW);
    }
}
