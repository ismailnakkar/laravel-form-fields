# laravel-form-fields

Server-rendered form controls and their refusals, accessible, in Blade. The package works out what a control and a
refusal must say; the app decides how they look:

- its error, read once from the bag a refused submit flashed back, by its dotted key, and the ids of its error line
  (`{id}-error`) and its hint (`{id}-hint`);
- `aria-invalid="true"` when refused and `aria-describedby` naming the caller's own ids, then the hint, then the error
  line (GOV.UK's order);
- its name as posted (`settings.min` posts as `settings[min]`) and its value, refilled from old input;
- whether a checkbox or a radio is ticked, as a refused submit left it, and a radio's id by its place in its group,
  which every radio is given (GOV.UK's: the first takes the field's id);
- a select's options, the chosen one compared as text;
- a refused form's error summary: a line per refused field, each a link to its control's id;
- the notice for a refusal no field on the page can mark (an expired link, a captcha whose widget is on another page),
  focused as the page loads when nothing else is refused.

What stays out, each someone else's: form builders (a page writes its own form and its fields), validation (Laravel's
form requests), buttons, confirms and busy states (`@ismailnakkar/ui-behaviours`), captcha widgets (laravel-captcha),
and editors and pickers (their own npm packages).

Two ways to use it:

- **[The components](#components)** (`<x-form-fields::field>`, `::checkbox`, `::radios`, `::error`, `::error-summary`,
  `::refusal`, `::flag-filter`, and the primitives `::label`, `::hint` and `::radio` for a widget of the page's own):
  one fixed markup in GOV.UK's order and patterns, with stable class names. The app keeps only its
  CSS, aimed at those classes and at `[aria-invalid="true"]`, and its words, in `lang/vendor/form-fields`. The package
  ships these views, their translations (en, ar, es, fr) and an auto-discovered service provider; it ships no CSS,
  config, routes or migrations, and publishes nothing.
- **[The core under your own markup](#the-core-under-your-own-markup)**: an app's own component builds a
  `FormFields\Control` and draws it.

Stable: from 1.0 it grows only by addition. The attributes printed, the ids made, and from 1.2 the components' markup
and class names, are a promise, pinned by tests: a change to one is a major release.

## Install

Needs PHP 8.4+ and Laravel 13.10+.

```bash
composer require ismailnakkar/laravel-form-fields:^2.0
```

The service provider is discovered by itself.

## Components

Each component is a class under `FormFields\View\Components`, registered as `form-fields` (`<x-form-fields::field>`),
over the core below: `Control`, `FieldError` and `ErrorSummary`. A page passes the default value only; a refused
submit's old input, its error and its marks come back by themselves.

Never override the views (`resources/views/vendor/form-fields`): the markup is the promise, the same in every app and
pinned by the package's tests. Style the classes instead, and reword a line in the translations.

### `<x-form-fields::field>`

An input, a select or a textarea: the label, the hint, the error line, then the control (GOV.UK's order), between its
prefix and suffix when it has them. The caller's attributes (`class`, `placeholder`, `required`, `rows`, `inputmode`,
`dir`, `data-*`, …) go on the control, after the package's; a `class` joins the control's own.

| Prop          | What it does                                                                                              |
|---------------|-----------------------------------------------------------------------------------------------------------|
| `name`        | as posted, brackets or dots ([the name](#the-name)); required                                             |
| `label`       | the label's text; a `label` slot in its place takes markup (a note beside it, a required mark)           |
| `labelHidden` | the label read by a screen reader only (`ff-visually-hidden`): a search box whose placeholder says what it is |
| `id`          | the control's id; the key as an id when null ([the ids](#the-error))                                      |
| `type`        | an input's type, `select` or `textarea` (a `ControlType` or its value); `text` by default                 |
| `value`       | the default the control shows when no refused submit gives one back                                       |
| `options`     | a select's labels by value                                                                                |
| `blank`       | a select's first option, of value `''`, with this label                                                   |
| `bag`         | an error bag's name or a form's own `MessageBag`                                                          |
| `key`         | the key its error and old input are filed under where the name does not give it (a `urls[]` row's `urls.2`) |
| `readsError`  | false where the page says the field's error elsewhere                                                     |
| `refills`     | false where old input is another form's (one dialog per row)                                              |
| `oneTimeCode` | never refilled; the control asks for `autocomplete="one-time-code"` unless the caller names its own       |
| `control`     | a package's attributes for the `<input>` (laravel-settings' `FieldData::inputAttributes()`)               |
| `wrapper`     | the outer `<div>`'s attributes, for layout only ([the wrapper](#the-wrapper))                             |

These are `Control::of()`'s arguments ([the control](#the-control)) but `position` and `checked`: a field never draws a
radio or a checkbox (`<x-form-fields::radios>`, `<x-form-fields::checkbox>`), nor a hidden input or a button, and
throws an `InvalidArgumentException` for one. A field with no label throws a `LogicException` as it renders.

| Slot          | What it holds                                                                                             |
|---------------|-----------------------------------------------------------------------------------------------------------|
| `label`       | the label, with markup, in place of the prop                                                              |
| `hint`        | the hint (`{id}-hint`), which the control names in `aria-describedby`; its attributes (`aria-live`) go on it |
| `prefix`      | before the input, as GOV.UK's: a currency sign, an icon                                                   |
| `suffix`      | after the input: a unit                                                                                   |
| default       | a select's options of the page's own (an option's own `dir`), in place of `options`; the page marks the chosen one |

A slot that prints nothing (only whitespace, or an `@if` that was false) counts as not given. The prefix and the suffix
are hidden from a screen reader (`aria-hidden="true"`), as GOV.UK's are: the label says what they say ("Amount, in
dollars").

```blade
<x-form-fields::field name="email" type="email" label="Email" :value="$user->email" required>
    <x-slot:hint>We never share it.</x-slot:hint>
</x-form-fields::field>
```

prints, refused (here and below with the views' indents trimmed),

```html
<div class="ff-field ff-field--error">
    <label for="email" class="ff-label">Email</label>
    <div id="email-hint" class="ff-hint">We never share it.</div>
    <p id="email-error" class="ff-error"><span class="ff-visually-hidden">Error:</span> Enter a valid email address.</p>
    <input id="email" type="email" name="email" value="a@" aria-invalid="true" aria-describedby="email-hint email-error" class="ff-input" required="required">
</div>
```

and with a prefix and a suffix, its control

```html
<div class="ff-input__wrapper">
    <div class="ff-input__prefix" aria-hidden="true">$</div>
    <input id="amount" type="text" name="amount" class="ff-input" inputmode="decimal">
    <div class="ff-input__suffix" aria-hidden="true">per item</div>
</div>
```

A select is `<select class="ff-select">` with its `<option>`s, a textarea `<textarea class="ff-textarea">`. The
control's class says what it is: `ff-input` only on an input HTML applies `readonly` to
([`ControlType::takesReadOnly()`](#the-control)); a file is `ff-file`, a colour `ff-color`, a range `ff-range`, which
CSS's `:read-only` always matches. So `.ff-input:read-only, .ff-textarea:read-only` styles exactly the controls a
`readonly` shuts; the component adds no class of its own for it.

### `<x-form-fields::checkbox>`

One box with its label beside it, GOV.UK's single checkbox: the error line above, then the box, its label and its hint.
A hidden `0` before the box posts when it is left unticked, so an untick is saved; it shares the box's `form` and
`disabled`, so a shut box posts nothing to overwrite what is stored. The caller's attributes (`required`,
`role="switch"`, …) go on the box.

| Prop          | What it does                                                                                              |
|---------------|-----------------------------------------------------------------------------------------------------------|
| `name`        | as posted; required                                                                                       |
| `label`       | the label's text; a `label` slot in its place takes markup (a link to the terms)                         |
| `value`       | what the ticked box posts; `1` by default                                                                 |
| `checked`     | ticked when no refused submit says otherwise                                                              |
| `postsUntick` | whether the hidden `0` is drawn: yes by default, but for a list's box (`tags[]`), where a `0` would join the values ticked (asking for one there throws) |
| `id`, `bag`, `key`, `readsError`, `refills`, `control` | as the field's (`control`: a settings toggle's `inputAttributes()`)              |
| `wrapper`     | the outer `<div>`'s attributes, for layout only ([the wrapper](#the-wrapper))                             |

Slots: `label`, `hint`.

```html
<div class="ff-field ff-field--checkbox ff-field--error">
    <p id="terms-error" class="ff-error"><span class="ff-visually-hidden">Error:</span> Agree to the terms.</p>
    <div class="ff-checkbox">
        <input type="hidden" name="terms" value="0">
        <input id="terms" type="checkbox" name="terms" value="1" aria-invalid="true" aria-describedby="terms-hint terms-error" class="ff-checkbox__input" required="required">
        <label for="terms" class="ff-checkbox__label">I agree to the <a href="/terms">terms</a></label>
        <div id="terms-hint" class="ff-hint ff-checkbox__hint">You can leave at any time.</div>
    </div>
</div>
```

### `<x-form-fields::radios>` and `<x-form-fields::radio>`

A radio group, GOV.UK's: a `<fieldset>` marked by its error ([`radioGroupAttributes()`](#the-error)), its legend, hint
and error line, then a radio per option, the first taking the field's id, the next `{id}-2`, so the summary's link
reaches the first. The caller's attributes go on the fieldset, but `required`, which goes on each radio.

| Prop          | What it does                                                                                              |
|---------------|-----------------------------------------------------------------------------------------------------------|
| `name`        | as posted; required                                                                                       |
| `legend`      | the legend's text; a `legend` slot in its place takes markup                                              |
| `options`     | labels by value, or a backed enum's cases, each labelled by its `label()` (a case without one throws)     |
| `value`       | the radio ticked when no refused submit says otherwise, compared as text: a case as its value             |
| `id`, `bag`, `key`, `readsError`, `refills` | as the field's                                                             |
| `wrapper`     | the fieldset's attributes for layout ([the wrapper](#the-wrapper)), joined by the caller's own            |

Slots: `legend`, `hint`, and the default slot: radios of the page's own layout (cards, a choice with parts), in place
of `options`, each an `<x-form-fields::radio>` (props `name`, `position` from 1, `value`, `checked`, `id`, `bag`, `key`,
`refills`; the caller's attributes on the input) with a label of the page's. A group with no legend, or with radios both
by `options` and by the slot, or by neither, throws a `LogicException` as it renders.

```blade
<x-form-fields::radios name="method" legend="Payout method" :options="PayoutMethod::cases()" :value="$chosen" required />
```

```html
<fieldset role="radiogroup" aria-invalid="true" aria-describedby="method-error" class="ff-field ff-field--radios ff-field--error">
    <legend class="ff-legend">Payout method</legend>
    <p id="method-error" class="ff-error"><span class="ff-visually-hidden">Error:</span> Choose how to be paid.</p>
    <div class="ff-radios">
        <div class="ff-radios__item">
            <input id="method" type="radio" name="method" value="paypal" class="ff-radios__input" required="required">
            <label for="method" class="ff-radios__label">PayPal</label>
        </div>
        <div class="ff-radios__item">
            <input id="method-2" type="radio" name="method" value="crypto" class="ff-radios__input" required="required">
            <label for="method-2" class="ff-radios__label">Crypto</label>
        </div>
    </div>
</fieldset>
```

### `<x-form-fields::error>`

The error line alone, for a widget no `Control` builds (a captcha's frame), on the page beside it; a refusal with no
field on the page to mark is a [notice](#x-form-fieldsrefusal) instead. By `name` (with `id`, `bag` and `key` as its
control's), or by the `control` it speaks for, or by an `error` already read (a `FieldError`). Nothing when the field
was not refused. The caller's attributes go on the line; it never takes `role="alert"` (one throws): the refused control
names it in `aria-describedby`, so a screen reader reads it there.

```blade
<x-form-fields::error name="cf-turnstile-response" id="captcha" />
```

```html
<p id="captcha-error" class="ff-error"><span class="ff-visually-hidden">Error:</span> Solve the CAPTCHA.</p>
```

### `<x-form-fields::error-summary>`

A refused form's error summary, GOV.UK's, at the form's top: a heading, then a line per refused field, each a plain
link to its control ([the summary](#the-summary)); nothing when nothing was refused. Props `bag`, `ids`, `only` and
`except`, as `ErrorSummary::of()` takes them; the caller's attributes go on it. A `title` slot words the heading in
place of `error-summary.title` (an empty one keeps it). It carries no live role: the refused field a script focuses
reads its own line. `data-error-summary` and `tabindex="-1"` are there for a script to find and focus it:
`@ismailnakkar/ui-behaviours` from 5.4 focuses `[data-error-summary]` first when the page loads under
`data-focus-invalid`, so a screen reader hears what was refused before it goes through the fields.

```blade
<x-form-fields::error-summary :ids="['cf-turnstile-response' => 'captcha']" />
```

```html
<div class="ff-error-summary" data-error-summary tabindex="-1">
    <h2 class="ff-error-summary__title">There is a problem</h2>
    <ul class="ff-error-summary__list">
        <li><a href="#email">Enter your email.</a></li>
        <li><a href="#captcha">Solve the CAPTCHA.</a></li>
    </ul>
</div>
```

Two forms on one page that share the default bag (a sign-in and a sign-up side by side) give each summary its own
fields, `only` or `except`, and a sign-in its own heading:

```blade
<x-form-fields::error-summary :only="['email', 'password']">
    <x-slot:title>We could not sign you in</x-slot:title>
</x-form-fields::error-summary>
```

### `<x-form-fields::refusal>`

The notice for a refusal no field on the page can mark, so no error line says it and no error summary links it: a
reset link expired (its address and token are hidden inputs), a captcha refused whose widget is on another page, an
action of no fields refused (subscribe, cancel), a hidden input tampered with. Nothing when nothing was refused. A
refused field on the page is its error line's and the summary's, never this: a page may print both, each for its own.

| Prop       | What it does                                                                                              |
|------------|-----------------------------------------------------------------------------------------------------------|
| `name`     | the one field whose refusal it says, by name or key, brackets or dots                                     |
| `keys`     | the fields whose refusals it says, in this order                                                          |
| `bag`      | an error bag's name or a form's own `MessageBag`                                                          |
| `message`  | a refusal given as is, read from no bag (a lock's wait worded by the page); null for none                 |
| `live`     | `role="alert"`, for a notice that arrives without a page load (a script inserts it)                       |
| `prefixed` | the visually hidden `refusal.prefix` ("Error:") before the messages; true by default                     |
| `wrapper`  | the notice's attributes for layout, as the other components' ([the wrapper](#the-wrapper))                |

It takes one of `name`, `keys` and `message`; given none, it says every refusal of the bag, for a page whose forms
have no fields. Each field's message is the one its error line would say (`FieldError::of()`: its first, else its
first item's); a message said by two fields is said once. One message is a paragraph, several a list. The default slot
follows them (a link to start again, a button that fixes it). The caller's attributes go on the notice, after the
wrapper's; a `class` joins the package's.

It carries no live role: one drawn with the page is read when it takes the focus. `data-focus-invalid-fallback` and
`tabindex="-1"` are there for `@ismailnakkar/ui-behaviours` from 5.3: under `data-focus-invalid`, it focuses the
notice as the page loads when no error summary or refused field takes the focus, so a screen reader hears the refusal.
Inside a `<dialog>` it is skipped (the dialog's `autofocus` owns the focus there). `live` is for one a script inserts
into a page already read; a caller's own `role` throws an `InvalidArgumentException`, as do two of `name`, `keys` and
`message`.

```blade
<x-form-fields::refusal :keys="['email', 'token']" />
```

prints, refused,

```html
<div class="ff-refusal" tabindex="-1" data-focus-invalid-fallback>
    <span class="ff-visually-hidden">Error:</span>
    <p class="ff-refusal__message">This password reset link has expired.</p>
</div>
```

and with several messages and a slot,

```blade
<x-form-fields::refusal :keys="['file-ids', 'action']" bag="files">
    <a href="/files">Back to your files</a>
</x-form-fields::refusal>
```

```html
<div class="ff-refusal" tabindex="-1" data-focus-invalid-fallback>
    <span class="ff-visually-hidden">Error:</span>
    <ul class="ff-refusal__list">
        <li>Pick a file.</li>
        <li>Pick an action.</li>
    </ul>
    <div class="ff-refusal__extra"><a href="/files">Back to your files</a></div>
</div>
```

### `<x-form-fields::flag-filter>`

A list's filter on a yes-or-no column: a field's select of three states, blank for any, `1` for yes, `0` for no. It reads
no error and refills no old input, as a filter no form refuses; its `value` is the list's query as given (`true`, `1` or
`'1'` for yes, `false`, `0` or `'0'` for no, null or `''` for any). Props `name`, `label`, `value`, `id`, `labelHidden`,
`yes`, `no`, `any` for the options' labels, the translations' when null, and `wrapper`. The caller's attributes go on the
select.

```blade
<x-form-fields::flag-filter name="earnings_disabled" label="Earnings" yes="Disabled" no="Enabled" :value="$filters['earnings_disabled']" />
```

```html
<div class="ff-field">
    <label for="earnings_disabled" class="ff-label">Earnings</label>
    <select id="earnings_disabled" name="earnings_disabled" class="ff-select">
        <option value="">Any</option>
        <option value="1">Disabled</option>
        <option value="0" selected>Enabled</option>
    </select>
</div>
```

### The wrapper

`field`, `checkbox`, `radios`, `flag-filter` and `refusal` take a `wrapper`, an array or a `ComponentAttributeBag` of
attributes for their outer element (a refusal's one element), as GOV.UK Frontend's `formGroup`: for layout only (a grid
column, a `data-*` a script reads). The
package's classes come first and the wrapper's `class` is joined after them; values are raw and escaped here. An `id`, a
`role` or an `aria-*` belongs to the control or the fieldset, and throws an `InvalidArgumentException`.

```blade
<x-form-fields::field name="city" label="City" :wrapper="['class' => 'col-md-6']" />
```

```html
<div class="ff-field col-md-6">
    <label for="city" class="ff-label">City</label>
    <input id="city" type="text" name="city" class="ff-input">
</div>
```

### A widget of the page's own

There is no slot that replaces a component's control: the control is where the package's marks and refill live. A
one-off widget (a read-only copy of a value, an input beside a live line of the page's) is composed of the primitives
instead, with the package's ids, and its own element takes `Control::attributes($attributes, hinted: true)`, so
`aria-invalid`, `aria-describedby` and old input stay the package's:

- **`<x-form-fields::label>`**: `<label for="{id}" class="ff-label">`, the slot its text; `hidden` adds
  `ff-visually-hidden`. Its `for` is the control's id: a `control`'s (a radio's by its place), else the id the control
  built with the same `name`, `id`, `bag` and `key` takes. The caller's attributes go on it, a `for` dropped.
- **`<x-form-fields::hint>`**: `<div id="{id}-hint" class="ff-hint">`, the slot its text, by the same `name`, `id`,
  `bag`, `key`, `control` or `error`. The caller's attributes (`aria-live`) go on it, an `id` dropped.
- **`<x-form-fields::error>`**: the line ([above](#x-form-fieldserror)), by the same.

Each throws an `InvalidArgumentException` when given no name, control or error.

```blade
@php($account = FormFields\Control::of('account', value: $destination->account))
<div @class(['ff-field', 'ff-field--error' => $account->error->refused()])>
    <x-form-fields::label :control="$account">Account</x-form-fields::label>
    <x-form-fields::hint :control="$account" aria-live="polite">{{ $methodLine }}</x-form-fields::hint>
    <x-form-fields::error :control="$account" />
    <input {{ $account->attributes(new Illuminate\View\ComponentAttributeBag(['class' => 'ff-input', 'dir' => 'ltr']), hinted: true) }}>
</div>
```

prints, refused,

```html
<div class="ff-field ff-field--error">
    <label for="account" class="ff-label">Account</label>
    <div id="account-hint" class="ff-hint" aria-live="polite">Your PayPal email.</div>
    <p id="account-error" class="ff-error"><span class="ff-visually-hidden">Error:</span> Enter a PayPal email.</p>
    <input id="account" type="text" name="account" value="me@" aria-invalid="true" aria-describedby="account-hint account-error" class="ff-input" dir="ltr">
</div>
```

A variant that keeps coming back across pages becomes a typed prop of a component in a later minor release, never a
copy of the markup in an app.

### The classes to style

The package ships no CSS. An app styles these, and a refused control by `[aria-invalid="true"]`:

| Class                                            | On                                                                         |
|--------------------------------------------------|----------------------------------------------------------------------------|
| `ff-field`                                       | a field's group: a field's or a checkbox's `<div>`, a radio group's `<fieldset>` |
| `ff-field--error`                                | the group of a refused field                                               |
| `ff-field--checkbox`, `ff-field--radios`         | a checkbox's group, a radio group                                          |
| `ff-label`                                       | a field's label, an `<x-form-fields::label>`                               |
| `ff-legend`                                      | a radio group's legend                                                     |
| `ff-hint`                                        | a hint, an `<x-form-fields::hint>`                                         |
| `ff-error`                                       | an error line                                                              |
| `ff-visually-hidden`                             | read by a screen reader only: an error line's or a notice's "Error:", a hidden label |
| `ff-input`                                       | an input that takes `readonly`                                             |
| `ff-file`, `ff-color`, `ff-range`                | a file, a colour or a range input                                          |
| `ff-select`, `ff-textarea`                       | a select, a textarea                                                       |
| `ff-input__wrapper`, `ff-input__prefix`, `ff-input__suffix` | an input with a prefix or a suffix, and each                    |
| `ff-checkbox`, `ff-checkbox__input`, `ff-checkbox__label`, `ff-checkbox__hint` | a checkbox's row, its box, label and hint    |
| `ff-radios`, `ff-radios__item`, `ff-radios__input`, `ff-radios__label` | a group's radios, each row, its radio and label      |
| `ff-error-summary`, `ff-error-summary__title`, `ff-error-summary__list` | the error summary, its heading and its list         |
| `ff-refusal`, `ff-refusal__message`, `ff-refusal__list`, `ff-refusal__extra` | a refusal notice, its one message, its list of several, and its slot |

`ff-visually-hidden` must hide its text from sight only, as GOV.UK's does:

```css
.ff-visually-hidden {
    position: absolute !important;
    width: 1px !important;
    height: 1px !important;
    margin: 0 !important;
    padding: 0 !important;
    overflow: hidden !important;
    clip-path: inset(50%) !important;
    border: 0 !important;
    white-space: nowrap !important;
    user-select: none;
}
```

### The words

In `form-fields::messages`, nested by subject, shipped in en, ar, es and fr. An app rewords only the keys it changes,
in `lang/vendor/form-fields/{locale}/messages.php`, which Laravel merges over the package's:

| Key                     | English              | Where                                     |
|-------------------------|----------------------|-------------------------------------------|
| `error.prefix`          | `Error:`             | before every error line, visually hidden  |
| `error-summary.title`   | `There is a problem` | the error summary's heading               |
| `flag-filter.any`       | `Any`                | a flag filter's blank option              |
| `flag-filter.yes`       | `Yes`                | a flag filter's `1`                       |
| `flag-filter.no`        | `No`                 | a flag filter's `0`                       |
| `refusal.prefix`        | `Error:`             | before a refusal notice's messages, visually hidden |

## The core under your own markup

An app that draws its own markup builds the control in its own component, once:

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

`ControlType::takesReadOnly()` says whether HTML applies `readonly` to a type (text-like inputs, number, the date and
time inputs, a textarea): CSS's `:read-only` matches every other control always, so a read-only look goes only on one
that takes it.

`ComponentAttributeBag` trims each value it prints, so an input's value loses spaces at its ends, as `TrimStrings`
leaves a posted one.

### The summary

`ErrorSummary::of($bag = 'default', $ids = [], $only = null, $except = null)` gives a refused form's summary lines, a
`SummaryEntry` each: `key` (the field's dotted key), `id` (its control's), `message` and `href` (`#` and the id). A
field is listed once, at its first message in the bag's order, saying what its error line says.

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
- **`$only` or `$except`**, never both (an `InvalidArgumentException`), for forms that share a bag: the fields to
  list, or to leave out, named as in `$ids` (name or key, brackets or dots). A list named takes its items: `['tags']`
  takes `tags.0` and `tags.2`, `['rates']` takes `rates.US`. A line is matched by its field, so a list drawn as one
  control (`$ids` `['tags[]' => 'tags']`) is kept or left out whole when any of it is named (`tags.0`). `only: []`
  lists nothing; `except: []` leaves nothing out.

## Development

`composer check` runs Pint (`--test`), PHPStan, then PHPUnit. It needs no database. `testbench.yaml` registers the
service provider for PHPStan, so it sees the package's views.

## Upgrading

### From 2.0

Nothing changes: `ErrorSummary::of()` and `<x-form-fields::error-summary>` take `only` and `except`, and the component
a `title` slot, all optional. `<x-form-fields::refusal>`, its classes and its `refusal.prefix` key are new; an app that
rewords the package's keys adds `refusal.prefix` if it wants its own word.

```bash
composer require ismailnakkar/laravel-form-fields:^2.1
```

### From 1.2

The error summary is named as GOV.UK names it: `<x-form-fields::summary>` is now `<x-form-fields::error-summary>`, and
its heading's key `summary.title` is now `error-summary.title` (move an override in `lang/vendor/form-fields`). Its
markup is unchanged. The core `ErrorSummary::of()` is unchanged.

```bash
composer require ismailnakkar/laravel-form-fields:^2.0
```

### From 1.1

Nothing changes: the components, their primitives and wrapper, their service provider and translations, and
`ControlType::takesReadOnly()` are new.
An app's own components keep working as they are.

### From 1.0

1.1 requires Laravel 13.10 or newer; nothing else changes.

## Licence

MIT.
