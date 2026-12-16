<?php

declare(strict_types=1);

namespace FormFields\View;

use FormFields\Control;

/**
 * One radio of a group drawn from its options: its control and its label.
 *
 * @internal
 */
final readonly class Choice
{
    public function __construct(
        public Control $control,
        public string $label,
    ) {}
}
