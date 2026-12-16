<?php

declare(strict_types=1);

namespace FormFields;

/** What a control is: an `<input>` of one of HTML's types, a `<select>` or a `<textarea>`. */
enum ControlType: string
{
    case button = 'button';
    case checkbox = 'checkbox';
    case color = 'color';
    case date = 'date';
    case datetimeLocal = 'datetime-local';
    case email = 'email';
    case file = 'file';
    case hidden = 'hidden';
    case image = 'image';
    case month = 'month';
    case number = 'number';
    case password = 'password';
    case radio = 'radio';
    case range = 'range';
    case reset = 'reset';
    case search = 'search';
    case submit = 'submit';
    case tel = 'tel';
    case text = 'text';
    case time = 'time';
    case url = 'url';
    case week = 'week';
    case select = 'select';
    case textarea = 'textarea';

    public function element(): Element
    {
        return $this->traits()->element;
    }

    /**
     * Whether a refused submit's old input refills its value: what the person entered or chose comes back. A password
     * never does; a checkbox's, a radio's or a button's value is the page's, never the person's (whether a checkbox or a
     * radio is ticked comes back instead: {@see checkable()}); a file is never flashed.
     */
    public function refills(): bool
    {
        return $this->traits()->refills;
    }

    /**
     * Whether a refusal marks it (`aria-invalid` and its error line in `aria-describedby`). A radio never is: ARIA takes
     * `aria-invalid` on its group (`FieldError::radioGroupAttributes()`), not on a radio. A hidden input never is: no one
     * sees or focuses it, so its mark would tell no one. A button never is: ARIA takes no `aria-invalid` on a button.
     */
    public function marksRefusal(): bool
    {
        return $this->traits()->marksRefusal;
    }

    /** Whether it is ticked or chosen (`checked`), which a refused submit's old input gives back: a checkbox and a radio. */
    public function checkable(): bool
    {
        return $this->traits()->checkable;
    }

    /**
     * Whether its id is made from its place in a group of one name, as GOV.UK makes it: the first takes the field's id,
     * the next `{id}-2`, then `{id}-3`. A radio, never drawn alone: it needs its place (`Control::of()` refuses one
     * without), and a summary's link to the field reaches the first.
     */
    public function takesPosition(): bool
    {
        return $this->traits()->takesPosition;
    }

    /**
     * Whether HTML applies `readonly` to it: a text-like input (text, search, url, tel, email, password), a number, a
     * date or time input and a textarea. Every other control ignores `readonly`, and CSS's `:read-only` matches it
     * always (a checkbox, a radio, a select, a file, a colour, a range, a hidden input, a button), so a read-only look
     * belongs only on a control that takes it.
     */
    public function takesReadOnly(): bool
    {
        return $this->traits()->takesReadOnly;
    }

    private function traits(): TypeTraits
    {
        return match ($this) {
            self::select   => new TypeTraits(Element::select, refills: true, marksRefusal: true, checkable: false, takesPosition: false, takesReadOnly: false),
            self::textarea => new TypeTraits(Element::textarea, refills: true, marksRefusal: true, checkable: false, takesPosition: false, takesReadOnly: true),
            self::date, self::datetimeLocal, self::email, self::month, self::number, self::search, self::tel, self::text,
            self::time, self::url, self::week                    => new TypeTraits(Element::input, refills: true, marksRefusal: true, checkable: false, takesPosition: false, takesReadOnly: true),
            self::color, self::range                             => new TypeTraits(Element::input, refills: true, marksRefusal: true, checkable: false, takesPosition: false, takesReadOnly: false),
            self::hidden                                         => new TypeTraits(Element::input, refills: true, marksRefusal: false, checkable: false, takesPosition: false, takesReadOnly: false),
            self::checkbox                                       => new TypeTraits(Element::input, refills: false, marksRefusal: true, checkable: true, takesPosition: false, takesReadOnly: false),
            self::radio                                          => new TypeTraits(Element::input, refills: false, marksRefusal: false, checkable: true, takesPosition: true, takesReadOnly: false),
            self::password                                       => new TypeTraits(Element::input, refills: false, marksRefusal: true, checkable: false, takesPosition: false, takesReadOnly: true),
            self::file                                           => new TypeTraits(Element::input, refills: false, marksRefusal: true, checkable: false, takesPosition: false, takesReadOnly: false),
            self::button, self::image, self::reset, self::submit => new TypeTraits(Element::input, refills: false, marksRefusal: false, checkable: false, takesPosition: false, takesReadOnly: false),
        };
    }
}
