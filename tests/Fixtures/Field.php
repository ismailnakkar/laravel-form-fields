<?php

declare(strict_types=1);

namespace FormFields\Tests\Fixtures;

use FormFields\Control;
use FormFields\ControlType;
use FormFields\FieldError;
use Illuminate\Contracts\Support\MessageBag;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Illuminate\View\ComponentAttributeBag;
use Stringable;

/** The README's example: an app's `<x-ui.field>`, its markup and look its own, its core the package's. */
final class Field extends Component
{
    public readonly Control $field;

    /**
     * @param  array<array-key, string|Stringable>  $options
     * @param  ComponentAttributeBag|null  $control  a package's attributes for the input
     */
    public function __construct(
        string $name,
        public readonly string $label,
        ?string $id = null,
        ?int $position = null,
        ControlType|string $type = ControlType::text,
        mixed $value = null,
        bool $checked = false,
        array $options = [],
        ?string $blank = null,
        string|MessageBag $bag = FieldError::DEFAULT_BAG,
        bool $oneTimeCode = false,
        ?ComponentAttributeBag $control = null,
    ) {
        $this->field = Control::of(
            name: $name,
            id: $id,
            position: $position,
            type: $type,
            value: $value,
            checked: $checked,
            options: $options,
            blank: $blank,
            bag: $bag,
            oneTimeCode: $oneTimeCode,
            control: $control,
        );
    }

    public function render(): View
    {
        /** @var view-string $view the fixture's, under tests/Fixtures/views */
        $view = 'components.field';

        return view($view);
    }
}
