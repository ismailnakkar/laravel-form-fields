<?php

declare(strict_types=1);

namespace FormFields;

/** One `<option>` of a select: its value and label as text, and whether it is the one chosen. */
final readonly class Option
{
    public function __construct(
        public string $value,
        public string $label,
        public bool $selected,
    ) {}
}
