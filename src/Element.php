<?php

declare(strict_types=1);

namespace FormFields;

/** The element a control is drawn as. */
enum Element
{
    case input;
    case select;
    case textarea;
}
