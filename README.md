# laravel-form-fields

The accessible core of a Blade form field, under the app's own markup. An app's field component builds a
`FormFields\Control` and draws it; the package works out what the control must say, the app how it looks:

- its error, read once from the bag a refused submit flashed back, by its dotted key, and the ids of its error line
  (`{id}-error`) and its hint (`{id}-hint`);
- `aria-invalid="true"` when refused and `aria-describedby` naming the caller's own ids, then the hint, then the error
  line (GOV.UK's order);
- its name as posted (`settings.min` posts as `settings[min]`) and its value, refilled from old input;
- whether a checkbox or a radio is ticked, as a refused submit left it, and a radio's id by its place in its group,
  which every radio is given (GOV.UK's: the first takes the field's id);
- a select's options, the chosen one compared as text;
- a refused form's error summary: a line per refused field, each a link to its control's id.

No views, styles, service provider, config, routes or translations: the label, the wrapper, the error line's element
and every class stay the app's.

Stable: from 1.0 it grows only by addition. The attributes printed and the ids made are a promise, pinned by tests: a
change to one is a major release.

## Install

Needs PHP 8.4+ and Laravel 13.10+.

```bash
composer require ismailnakkar/laravel-form-fields
```

## Use

The app's component takes the props it needs and builds the control once:

```php
namespace App\View\Components\Ui;

use FormFields\Control;
use FormFields\ControlType;
use FormFields\FieldError;
use Illuminate\Contracts\Support\MessageBag;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Illuminate\View\ComponentAttributeBag;

final class Field extends Component
{
    public readonly Control $field;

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
        return view('components.ui.field');
    }
}
```

Its view draws the hint and the error line with the ids the control names, then the control with `attributes()`, in
GOV.UK's order: the label, the hint, the error line, the control. The line starts with a visually hidden "Error:", in
the app's words and class, so a screen reader that lands on it, or reads the page in order, hears it is an error:

```blade
@use('FormFields\Element')
<div class="field">
    <label for="{{ $field->id }}">{{ $label }}</label>
    @isset($hint)
        <p id="{{ $field->error->hintId() }}" class="field-hint">{{ $hint }}</p>
    @endisset
    @if ($field->error->refused())
        <p {{ $field->error->lineAttributes() }} class="field-error"><span class="visually-hidden">{{ __('Error:') }}</span> {{ $field->error->message }}</p>
    @endif
    @if ($field->type->element() === Element::select)
        <select {{ $field->attributes($attributes, isset($hint)) }}>
            @foreach ($field->options as $option)
                <option value="{{ $option->value }}" @selected($option->selected)>{{ $option->label }}</option>
            @endforeach
        </select>
    @elseif ($field->type->element() === Element::textarea)
        <textarea {{ $field->attributes($attributes, isset($hint)) }}>{{ $field->value }}</textarea>
    @else
        <input {{ $field->attributes($attributes, isset($hint)) }}>
    @endif
</div>
```

A page passes the default value only (a box's default tick as `checked`); a refused submit's old input comes back by
itself:

```blade
<x-ui.field name="email" type="email" label="Email" :value="$user->email" required>
    <x-slot:hint>We never share it.</x-slot:hint>
</x-ui.field>
```

prints, refused,

```html
<div class="field">
    <label for="email">Email</label>
    <p id="email-hint" class="field-hint">We never share it.</p>
    <p id="email-error" class="field-error"><span class="visually-hidden">Error:</span> Enter a valid email address.</p>
    <input id="email" type="email" name="email" value="a@" aria-invalid="true" aria-describedby="email-hint email-error" required="required">
</div>
```

A field inside a `<details>` (an Advanced section) is hidden while it is closed, and a script that focuses the first
refused field skips a hidden one. So every `<details>` holding a refused field renders `open` on the server:

```blade
<details @if ($errors->hasAny(['alias', 'password'])) open @endif>
    <summary>Advanced</summary>
    <x-ui.field name="alias" label="Alias" />
    <x-ui.field name="password" type="password" label="Password" />
</details>
```

A radio group is a `<fieldset>` marked by its error (`radioGroupAttributes()`), its hint and error line inside, then a
control per radio, each given its place in the group (`position`, which a radio cannot go without): the first radio's
id is the field's, the next `{id}-2`, as GOV.UK numbers them, so the summary's link to the field reaches the first
radio with no id named. An anonymous component, `resources/views/components/ui/radios.blade.php`:

```blade
@use('FormFields\Control')
@use('FormFields\FieldError')
@props(['name', 'legend', 'options', 'value' => null])
@php($group = FieldError::of($name))
<fieldset {{ $group->radioGroupAttributes($attributes, isset($hint)) }}>
    <legend>{{ $legend }}</legend>
    @isset($hint)
        <p id="{{ $group->hintId() }}" class="field-hint">{{ $hint }}</p>
    @endisset
    @if ($group->refused())
        <p {{ $group->lineAttributes() }} class="field-error"><span class="visually-hidden">{{ __('Error:') }}</span> {{ $group->message }}</p>
    @endif
    @foreach ($options as $option => $label)
        @php($radio = Control::of($name, position: $loop->iteration, type: 'radio', value: $option, checked: (string)$option === (string)$value))
        <div class="choice">
            <input {{ $radio->attributes() }}>
            <label for="{{ $radio->id }}">{{ $label }}</label>
        </div>
    @endforeach
</fieldset>
```

The form's error summary, at its top, lists what was refused, each line a plain link to its field, as GOV.UK's does:
the browser follows it to the control's id with no script. It carries no live role: a script focusing the first
refused field when the page loads (`@ismailnakkar/ui-behaviours`' `data-focus-invalid`) makes that field read its own
error line, through its `aria-describedby`, so nothing is read twice. A `<div>` takes no `aria-labelledby` (ARIA names
no generic element), so the heading is not tied to it. Each line links its field with the `href` and says the `message`
of an `ErrorSummary` entry. An anonymous component,
`resources/views/components/ui/error-summary.blade.php`:

```blade
@use('FormFields\ErrorSummary')
@use('FormFields\FieldError')
@props(['bag' => FieldError::DEFAULT_BAG, 'ids' => []])
@php($entries = ErrorSummary::of($bag, $ids))
@if ($entries !== [])
    <div class="error-summary">
        <h2>{{ __('There is a problem') }}</h2>
        <ul>
            @foreach ($entries as $entry)
                <li><a href="{{ $entry->href }}">{{ $entry->message }}</a></li>
            @endforeach
        </ul>
    </div>
@endif
```

A form whose controls name a bag passes it (`<x-ui.error-summary bag="invite" />`), and one with a control given its own
id names it ([the summary](#the-summary)). A captcha widget, which no `Control` builds, is given a fixed id on its
container (`id="captcha"`, with `tabindex="-1"` so the link can focus it) and listed by the `$ids` map under the key its
error is filed under: `<x-ui.error-summary :ids="['cf-turnstile-response' => 'captcha']" />`.

## The rules

### The name

`FieldName::of($name)` takes a name either way, brackets or dots, and gives both:

| Given                    | `key` (error, old input)  | `posted` (the `name` attribute) | `id()`                  |
|--------------------------|---------------------------|---------------------------------|-------------------------|
| `email`                  | `email`                   | `email`                         | `email`                 |
| `rates[US]`              | `rates.US`                | `rates[US]`                     | `rates-US`              |
| `settings.min`           | `settings.min`            | `settings[min]`                 | `settings-min`          |
| `urls[]`                 | `urls`                    | `urls[]`                        | `urls`                  |
| `translations.fr[title]` | `translations.fr.title`   | `translations[fr][title]`       | `translations-fr-title` |

PHP turns a dot in a posted name into `_`, so a dot always means an array field here. `isList()` says whether the name
posts as a list (`urls[]`, `filters.tags[]`): each control of the name adds its value to one array.

### The error

`FieldError::of($name, $id = null, $bag = 'default')` reads the shared `errors`, as `ShareErrorsFromSession` (or a
test's `withViewErrors()`) leaves it: the field's own error first, then, for an array field, its first item's
(`tags.*`), as both are said on its one line. `Control::of()` makes one for its control, as `$control->error`.

- **The ids.** `id` is the control's id: the one given, else the key as an id (`rates-US`), after a named bag's name
  (`invite-email`), so two forms on one page sharing a field name never share an id. `lineId()` is `{id}-error`,
  `hintId()` is `{id}-hint`.
- **A bag.** `bag` names an error bag (`withErrors($validator, 'invite')`), or is a `MessageBag` of a form's own that
  stands in for the shared one: one form among many sharing field names (a dialog per row) passes its messages, or an
  empty bag, and an `id` of its own.
- **`refused()`, `message`, `key`** serve a view that writes its own markup.
- **`describedBy(bool $hinted = false, ?string ...$ids)`** is the `aria-describedby` list alone, in GOV.UK's order: the
  ids given, then the hint when `$hinted`, then the error line when refused, each once, a null or empty one skipped;
  null for none.
- **`lineAttributes($attributes)`** is the error line's `id`, then the caller's attributes (a caller's `id` dropped).
  The line never takes `role="alert"`, and a caller's throws an `InvalidArgumentException`: the refused control names
  the line in `aria-describedby`, so a screen reader reads it there, and an alert would say it a second time.
- **`radioGroupAttributes($attributes, $hinted)`** marks a radio group's container (its `<fieldset>`):
  `role="radiogroup"`, where ARIA takes `aria-invalid` as a radio cannot, then the marks, then the caller's (a
  caller's `role` and `aria-invalid` dropped, its `aria-describedby` ids joined to the list).
- Errors kept elsewhere make one directly: `new FieldError($key, $id, $message)`.

### The control

`Control::of()` takes named arguments:

| Argument      | What it does                                                                                               |
|---------------|------------------------------------------------------------------------------------------------------------|
| `name`        | as posted, brackets or dots ([the name](#the-name))                                                        |
| `id`          | the field's id; when null, the error's ([the ids](#the-error))                                             |
| `position`    | a radio's place in its group, from 1, required for a radio ([a radio's id](#the-control))                  |
| `type`        | a `ControlType` or its value: an input's type, `select` or `textarea`; an unknown one throws `ValueError`  |
| `value`       | the default the control shows when no refused submit gives one back                                        |
| `checked`     | whether a checkbox or a radio is ticked when no refused submit says otherwise                              |
| `options`     | a select's labels by value                                                                                 |
| `blank`       | a select's first option, of value `''`, with this label                                                    |
| `bag`         | an error bag's name or a form's own `MessageBag` ([the error](#the-error))                                 |
| `key`         | the key its error and old input are filed under where the name does not give it: a `urls[]` row's `urls.2` |
| `readsError`  | false for a control no form refuses (a list's filter) or whose page says its errors elsewhere              |
| `refills`     | false where old input is another form's: one dialog per row, every row but the refused one's               |
| `oneTimeCode` | never refilled: the code just refused would come back, and the next one be typed after it                  |
| `control`     | a package's attributes for the `<input>`, values raw (laravel-settings' `FieldData::inputAttributes()`)    |

It gives `name` (a `FieldName`), `id`, `type`, `error`, `value` (an input's `value`, a textarea's text, a select's
chosen value; null for none), `checked` (whether a checkbox or a radio is ticked; false for any other control) and
`options`. A radio given no `position`, a `position` given to any type but a radio or below 1, and `checked` given to
any type but a checkbox or a radio throw an `InvalidArgumentException`.

- **The value as text.** A case is its value, a flag `1` or `0` (`(string) false` would be `''` and land on the blank
  option), a string, number or `Stringable` its text, anything else (an array) none.
- **Old input first.** A text input, a select or a textarea shows its old input when the session has the key, else
  the default: an emptied field comes back blank (`ConvertEmptyStringsToNull` flashed a null), never as stored, and
  an array flashed back by `name[]` shows nothing. A password, a checkbox's, a radio's or a button's value, a file and
  a `oneTimeCode` control are never refilled (`ControlType::refills()`), nor one given `refills: false`: the value is
  the default as given.
- **Ticked as the refused submit left it.** When the request carries a refused submit's old input (any key) and the
  control refills, a checkbox or a radio is ticked when its value, as text, is the one posted under its key, or, for a
  `name[]` list, among those posted; else it takes `checked`. A box with no `value` posts `on`, as HTML does. A box
  left unticked posts nothing, so a missing key is an untick: stored as ticked, unticked, refused, it comes back
  unticked. A hidden `0` before a checkbox (so an untick posts) works as is, but write it as plain markup
  (`<input type="hidden" name="agree" value="0">`), never as a `hidden` control, which would refill the ticked box's
  `1`. A box in a form that was not the refused one passes `refills: false`, or it reads as unticked; a `oneTimeCode`
  control keeps `checked` too. A package's `checked` (`control`) is the default over `checked`, as its `value` is.
- **A radio's id.** By its `position` in its group, which it cannot go without, a radio's id is the field's for the
  first and `{id}-{position}` after (`method`, `method-2`, `method-3`), GOV.UK's scheme
  (`ControlType::takesPosition()`). Its error, hint and line ids stay the field's, which its group's `<fieldset>`
  names (`radioGroupAttributes()`), and the error summary's default link reaches the first radio.
- **Marked where ARIA takes it.** A radio, a hidden input and a button are never marked refused
  (`ControlType::marksRefusal()`), whatever the bag says: a radio's group carries the mark
  (`FieldError::radioGroupAttributes()`), no one sees or focuses a hidden input, so its mark would tell no one, and
  ARIA takes no `aria-invalid` on a button.
- **One form among many.** On a page of one dialog per row sharing field names, the old input and the errors are the
  refused row's: every other row passes `refills: false` and `readsError: false` (or its own `bag`), and an `id` of
  its own.
- **A select's options**, `Option`s of `value`, `label` and `selected`, come with the blank one first; the chosen one
  is the option whose value equals the control's value as text, so nothing chosen stays on the blank one. One value:
  a `multiple` select is not covered.

### The attributes

`$control->attributes($attributes, $hinted)` gives, in this order:

1. `id`, an input's `type`, `name` as posted, an input's `value` (left out when null) and `checked` when ticked;
2. a package's attributes (`control`): its `type` over the control's, its `value` over the default and its `checked`
   as the default tick, never its `id`, `name` or marks;
3. `aria-invalid="true"` when refused ([where ARIA takes it](#the-control)), and `aria-describedby`, in GOV.UK's order:
   the ids of the caller's own `aria-describedby`, then the hint when `$hinted`, then the error line;
4. the caller's other attributes, over a package's; a `class` of both is joined, the package's first.

A caller's `id`, `type`, `name`, `value`, `checked` and `aria-invalid` are dropped: they tie the control to its label
and its lines, or say what the person chose. The control's own values and a package's are raw and escaped here; the
caller's come escaped from the Blade tag. `$hinted` is the view's: the control cannot see the slot (`isset($hint)`).

Both lines are shown when the field is refused: the hint, then the error, as the view draws them.

`ComponentAttributeBag` trims each value it prints, so an input's value loses spaces at its ends, as `TrimStrings`
leaves a posted one.

### The summary

`ErrorSummary::of($bag = 'default', $ids = [])` gives a refused form's summary lines, a `SummaryEntry` each: `key` (the
field's dotted key), `id` (its control's), `message` and `href` (`#` and the id). A field is listed once, at its first
message in the bag's order, saying what its error line says.

- **The ids meet by default.** Each line is read by `FieldError::of()`, as the field's control reads its own: the id is
  the key as an id after a named bag's name (`#rates-US`, `#invite-email`), the one a control built with no `id` takes.
- **A bag.** The one the form's controls take: a bag's name, or the form's own `MessageBag`.
- **`$ids`**, by field name or key, brackets or dots, names the controls not built with the default id:
  - a control given its own id: `['email' => 'sign-in-email']`;
  - a widget no `Control` builds, given a fixed id: a captcha's `['cf-turnstile-response' => 'captcha']`;
  - a list drawn as one control (`tags[]`, a `multiple` file input): `['tags[]' => 'tags']` takes its items'
    errors (`tags.0`, `tags.2`) on one line, its own error first, as the control's line says them.

  A radio group needs no entry: its first radio (`position: 1`) takes the field's id ([a radio's id](#the-control)).
  An item not named, nor any field above it, is its own field: one control per row (`urls[1]`, or `urls[]` with its
  row's `key`) gets a line per refused row (`#urls-1`). A named field takes the items under it that no nearer named
  field takes.

## Development

`composer check` runs Pint (`--test`), PHPStan, then PHPUnit. It needs no database.

## Upgrading

### From 1.0

1.1 requires Laravel 13.10 or newer; nothing else changes.

## Licence

MIT.
