<?php

declare(strict_types=1);

namespace FormFields;

/**
 * What a `ControlType` is, in one place: the element it is drawn as, whether old input refills it, whether a refusal
 * marks it, whether it is ticked or chosen and whether its id is made from its place in a group.
 *
 * @internal
 */
final readonly class TypeTraits
{
    public function __construct(
        public Element $element,
        public bool $refills,
        public bool $marksRefusal,
        public bool $checkable,
        public bool $takesPosition,
    ) {}
}
