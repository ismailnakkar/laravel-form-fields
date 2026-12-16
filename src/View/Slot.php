<?php

declare(strict_types=1);

namespace FormFields\View;

use Illuminate\View\ComponentSlot;

/**
 * Whether a component was given something to show, by a prop's text or a slot: a slot of only whitespace or Blade
 * comments (one whose `@if` printed nothing) is none.
 *
 * @internal
 */
final class Slot
{
    public static function given(mixed $content): bool
    {
        return match (true) {
            $content instanceof ComponentSlot => $content->hasActualContent(),
            is_string($content)               => trim($content) !== '',
            default                           => false,
        };
    }
}
