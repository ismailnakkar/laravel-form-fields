<?php

declare(strict_types=1);

namespace FormFields;

/** One line of an error summary: a refused field's message, linking to its control. */
final readonly class SummaryEntry
{
    /** The link to the control: `#` and its id. */
    public string $href;

    public function __construct(
        /** The dotted key of the field it speaks for (`rates.US`). */
        public string $key,
        /** The control's id, as `FieldError` and `Control` make it. */
        public string $id,
        /** What the field's error line says. */
        public string $message,
    ) {
        $this->href = "#{$id}";
    }
}
