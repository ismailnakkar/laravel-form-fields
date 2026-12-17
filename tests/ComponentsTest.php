<?php

declare(strict_types=1);

namespace FormFields\Tests;

use FormFields\Control;
use FormFields\FieldError;
use FormFields\Tests\Fixtures\Payout;
use FormFields\Tests\Fixtures\Tone;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\View\ComponentAttributeBag;
use Illuminate\View\ViewException;
use Throwable;

/**
 * The package's components, each pinned to the exact markup it prints: the markup and its class names are the
 * package's promise, which apps style and never copy. Whitespace between tags is the view's layout, not the promise.
 */
final class ComponentsTest extends TestCase
{
    public function test_a_clean_field(): void
    {
        $this->assertHtml(
            '<div class="ff-field"><label for="email" class="ff-label">Email</label>'
            . '<input id="email" type="email" name="email" value="me@example.com" class="ff-input" required="required"></div>',
            '<x-form-fields::field name="email" type="email" label="Email" value="me@example.com" required />',
        );
    }

    public function test_a_refused_hinted_field_reads_label_hint_line_then_control(): void
    {
        $this->shareErrors(['email' => 'Enter a valid email address.']);

        $this->assertHtml(
            '<div class="ff-field ff-field--error"><label for="email" class="ff-label">Email</label>'
            . '<div id="email-hint" class="ff-hint">We never share it.</div>'
            . '<p id="email-error" class="ff-error"><span class="ff-visually-hidden">Error:</span> Enter a valid email address.</p>'
            . '<input id="email" type="email" name="email" aria-invalid="true" aria-describedby="email-hint email-error" class="ff-input form-input"></div>',
            '<x-form-fields::field name="email" type="email" label="Email" class="form-input"><x-slot:hint>We never share it.</x-slot:hint></x-form-fields::field>',
        );
    }

    /** A hint slot's attributes go on the hint, its id the field's; one that prints nothing is no hint. */
    public function test_a_hints_attributes_and_an_empty_hint(): void
    {
        $this->assertHtml(
            '<div class="ff-field"><label for="account" class="ff-label">Account</label>'
            . '<div id="account-hint" class="ff-hint" aria-live="polite">Your PayPal email.</div>'
            . '<input id="account" type="text" name="account" aria-describedby="account-hint" class="ff-input"></div>',
            '<x-form-fields::field name="account" label="Account"><x-slot:hint id="other" aria-live="polite">Your PayPal email.</x-slot:hint></x-form-fields::field>',
        );

        $this->assertHtml(
            '<div class="ff-field"><label for="account" class="ff-label">Account</label>'
            . '<input id="account" type="text" name="account" class="ff-input"></div>',
            '<x-form-fields::field name="account" label="Account"><x-slot:hint>@if (false) Never. @endif</x-slot:hint></x-form-fields::field>',
        );
    }

    public function test_a_field_refills_its_old_input_over_its_default(): void
    {
        $this->flashOldInput(['title' => 'Posted']);

        $this->assertHtml(
            '<div class="ff-field"><label for="title" class="ff-label">Title</label>'
            . '<input id="title" type="text" name="title" value="Posted" class="ff-input"></div>',
            '<x-form-fields::field name="title" label="Title" value="Stored" />',
        );
    }

    public function test_a_field_of_a_named_bag_takes_its_id_and_its_error(): void
    {
        $this->shareErrors(['email' => 'Taken.'], 'invite');

        $this->assertHtml(
            '<div class="ff-field"><label for="email" class="ff-label">Your email</label>'
            . '<input id="email" type="text" name="email" class="ff-input"></div>'
            . '<div class="ff-field ff-field--error"><label for="invite-email" class="ff-label">Their email</label>'
            . '<p id="invite-email-error" class="ff-error"><span class="ff-visually-hidden">Error:</span> Taken.</p>'
            . '<input id="invite-email" type="text" name="email" aria-invalid="true" aria-describedby="invite-email-error" class="ff-input"></div>',
            '<x-form-fields::field name="email" label="Your email" /><x-form-fields::field name="email" label="Their email" bag="invite" />',
        );
    }

    /** One dialog per row: a row passes its own messages, its own id, and refills nothing of another row's. */
    public function test_a_field_of_a_forms_own_messages(): void
    {
        $this->flashOldInput(['title' => 'Row 1 posted']);

        $this->assertHtml(
            '<div class="ff-field ff-field--error"><label for="title-2" class="ff-label">Title</label>'
            . '<p id="title-2-error" class="ff-error"><span class="ff-visually-hidden">Error:</span> Too long.</p>'
            . '<input id="title-2" type="text" name="title" value="Row 2" aria-invalid="true" aria-describedby="title-2-error" class="ff-input"></div>',
            '<x-form-fields::field name="title" id="title-2" label="Title" value="Row 2" :bag="$bag" :refills="false" />',
            ['bag' => new MessageBag(['title' => 'Too long.'])],
        );
    }

    public function test_a_hidden_label_and_a_label_slot(): void
    {
        $this->assertHtml(
            '<div class="ff-field"><label for="search" class="ff-label ff-visually-hidden">Search</label>'
            . '<input id="search" type="search" name="search" class="ff-input" placeholder="Search"></div>',
            '<x-form-fields::field name="search" type="search" label="Search" label-hidden placeholder="Search" />',
        );

        $this->assertHtml(
            '<div class="ff-field"><label for="rate" class="ff-label">Rate <span class="note">US</span></label>'
            . '<input id="rate" type="text" name="rate" class="ff-input"></div>',
            '<x-form-fields::field name="rate"><x-slot:label>Rate <span class="note">US</span></x-slot:label></x-form-fields::field>',
        );
    }

    /** GOV.UK's input prefix and suffix, hidden from a screen reader: the label says what they say. */
    public function test_a_field_with_a_prefix_and_a_suffix(): void
    {
        $this->assertHtml(
            '<div class="ff-field"><label for="amount" class="ff-label">Amount, in dollars</label>'
            . '<div class="ff-input__wrapper"><div class="ff-input__prefix" aria-hidden="true">$</div>'
            . '<input id="amount" type="text" name="amount" class="ff-input" inputmode="decimal">'
            . '<div class="ff-input__suffix" aria-hidden="true">per item</div></div></div>',
            '<x-form-fields::field name="amount" label="Amount, in dollars" inputmode="decimal"><x-slot:prefix>$</x-slot:prefix><x-slot:suffix>per item</x-slot:suffix></x-form-fields::field>',
        );

        $this->assertHtml(
            '<div class="ff-field"><label for="days" class="ff-label">Days</label>'
            . '<div class="ff-input__wrapper"><input id="days" type="number" name="days" class="ff-input">'
            . '<div class="ff-input__suffix" aria-hidden="true">days</div></div></div>',
            '<x-form-fields::field name="days" type="number" label="Days"><x-slot:suffix>days</x-slot:suffix></x-form-fields::field>',
        );
    }

    public function test_a_select_and_a_textarea(): void
    {
        $this->assertHtml(
            '<div class="ff-field"><label for="tone" class="ff-label">Tone</label>'
            . '<select id="tone" name="tone" class="ff-select"><option value="">Pick one</option>'
            . '<option value="calm">Calm</option><option value="loud" selected>Loud</option></select></div>',
            '<x-form-fields::field name="tone" type="select" label="Tone" blank="Pick one" :options="[\'calm\' => \'Calm\', \'loud\' => \'Loud\']" :value="$tone" />',
            ['tone' => Tone::loud],
        );

        $this->shareErrors(['about' => 'Too short.']);

        $this->assertHtml(
            '<div class="ff-field ff-field--error"><label for="about" class="ff-label">About</label>'
            . '<p id="about-error" class="ff-error"><span class="ff-visually-hidden">Error:</span> Too short.</p>'
            . '<textarea id="about" name="about" aria-invalid="true" aria-describedby="about-error" class="ff-textarea" rows="4">Hi</textarea></div>',
            '<x-form-fields::field name="about" type="textarea" label="About" value="Hi" rows="4" />',
        );
    }

    /** A select's options of the page's own (an option's own `dir`) are its default slot. */
    public function test_a_selects_options_from_the_slot(): void
    {
        $this->assertHtml(
            '<div class="ff-field"><label for="folder" class="ff-label">Folder</label>'
            . '<select id="folder" name="folder" class="ff-select"><option value="0">/</option><option value="2" dir="auto" selected>Photos</option></select></div>',
            '<x-form-fields::field name="folder" type="select" label="Folder"><option value="0">/</option><option value="2" dir="auto" selected>Photos</option></x-form-fields::field>',
        );
    }

    /** The control's class names what it is: `ff-input` only where HTML applies `readonly`, so `:read-only` never greys a file. */
    public function test_the_controls_class_by_its_type(): void
    {
        $this->assertHtml(
            '<div class="ff-field"><label for="logo" class="ff-label">Logo</label><input id="logo" type="file" name="logo" class="ff-file"></div>'
            . '<div class="ff-field"><label for="shade" class="ff-label">Shade</label><input id="shade" type="color" name="shade" class="ff-color"></div>'
            . '<div class="ff-field"><label for="level" class="ff-label">Level</label><input id="level" type="range" name="level" class="ff-range"></div>'
            . '<div class="ff-field"><label for="secret" class="ff-label">Secret</label><input id="secret" type="password" name="secret" class="ff-input"></div>',
            '<x-form-fields::field name="logo" type="file" label="Logo" /><x-form-fields::field name="shade" type="color" label="Shade" />'
            . '<x-form-fields::field name="level" type="range" label="Level" /><x-form-fields::field name="secret" type="password" label="Secret" />',
        );
    }

    /** A one-time code asks the browser for one, unless the caller names its own autocomplete, and is never refilled. */
    public function test_a_one_time_code(): void
    {
        $this->flashOldInput(['code' => '123456']);

        $this->assertHtml(
            '<div class="ff-field"><label for="code" class="ff-label">Code</label>'
            . '<input id="code" type="text" name="code" class="ff-input" inputmode="numeric" autocomplete="one-time-code"></div>'
            . '<div class="ff-field"><label for="code" class="ff-label">Code</label>'
            . '<input id="code" type="text" name="code" class="ff-input" autocomplete="off"></div>',
            '<x-form-fields::field name="code" label="Code" one-time-code inputmode="numeric" /><x-form-fields::field name="code" label="Code" one-time-code autocomplete="off" />',
        );
    }

    /** A package's attributes (laravel-settings' `FieldData::inputAttributes()`): its type the field's, under the caller's. */
    public function test_a_packages_attributes(): void
    {
        $this->assertHtml(
            '<div class="ff-field"><label for="settings-min" class="ff-label">Minimum</label>'
            . '<input id="settings-min" type="number" name="settings[min]" value="5" min="1" class="ff-input"></div>',
            '<x-form-fields::field name="settings.min" label="Minimum" :value="5" :control="$control" />',
            ['control' => new ComponentAttributeBag(['type' => 'number', 'min' => 1])],
        );
    }

    public function test_a_field_needs_a_label(): void
    {
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('The field [email] needs a label');

        Blade::render('<x-form-fields::field name="email" />');
    }

    public function test_a_field_draws_no_checkbox_radio_hidden_input_or_button(): void
    {
        foreach (['checkbox', 'hidden', 'submit'] as $type) {
            $this->assertStringContainsString(
                "[agree] is a {$type}: a field draws",
                $this->refusal('<x-form-fields::field name="agree" label="Agree" :type="$type" />', ['type' => $type]),
            );
        }
    }

    public function test_a_clean_checkbox(): void
    {
        $this->assertHtml(
            '<div class="ff-field ff-field--checkbox"><div class="ff-checkbox">'
            . '<input type="hidden" name="agree" value="0">'
            . '<input id="agree" type="checkbox" name="agree" value="1" checked="checked" class="ff-checkbox__input">'
            . '<label for="agree" class="ff-checkbox__label">I agree</label></div></div>',
            '<x-form-fields::checkbox name="agree" label="I agree" checked />',
        );
    }

    /** GOV.UK's single checkbox: the error line above the box, the hint after its label. */
    public function test_a_refused_hinted_checkbox(): void
    {
        $this->shareErrors(['terms' => 'Agree to the terms.']);

        $this->assertHtml(
            '<div class="ff-field ff-field--checkbox ff-field--error">'
            . '<p id="terms-error" class="ff-error"><span class="ff-visually-hidden">Error:</span> Agree to the terms.</p>'
            . '<div class="ff-checkbox"><input type="hidden" name="terms" value="0">'
            . '<input id="terms" type="checkbox" name="terms" value="1" aria-invalid="true" aria-describedby="terms-hint terms-error" class="ff-checkbox__input" required="required">'
            . '<label for="terms" class="ff-checkbox__label">I agree to the <a href="/terms">terms</a></label>'
            . '<div id="terms-hint" class="ff-hint ff-checkbox__hint">You can leave at any time.</div></div></div>',
            '<x-form-fields::checkbox name="terms" required><x-slot:label>I agree to the <a href="/terms">terms</a></x-slot:label>'
            . '<x-slot:hint>You can leave at any time.</x-slot:hint></x-form-fields::checkbox>',
        );
    }

    /** Stored as ticked, unticked behind the hidden `0`, refused: it comes back unticked; ticked, it comes back ticked. */
    public function test_a_checkbox_comes_back_as_the_refused_submit_left_it(): void
    {
        $blade = '<x-form-fields::checkbox name="agree" label="Agree" :checked="$stored" />';

        $this->flashOldInput(['title' => 'Posted', 'agree' => '0']);
        $this->assertHtml(
            '<div class="ff-field ff-field--checkbox"><div class="ff-checkbox"><input type="hidden" name="agree" value="0">'
            . '<input id="agree" type="checkbox" name="agree" value="1" class="ff-checkbox__input">'
            . '<label for="agree" class="ff-checkbox__label">Agree</label></div></div>',
            $blade,
            ['stored' => true],
        );

        $this->flashOldInput(['title' => 'Posted', 'agree' => '1']);
        $this->assertHtml(
            '<div class="ff-field ff-field--checkbox"><div class="ff-checkbox"><input type="hidden" name="agree" value="0">'
            . '<input id="agree" type="checkbox" name="agree" value="1" checked="checked" class="ff-checkbox__input">'
            . '<label for="agree" class="ff-checkbox__label">Agree</label></div></div>',
            $blade,
            ['stored' => false],
        );
    }

    /** The hidden `0` shares the box's form and its `disabled`: a shut box posts no untick to overwrite what is stored. */
    public function test_a_checkboxs_untick_follows_the_box(): void
    {
        $this->assertHtml(
            '<div class="ff-field ff-field--checkbox"><div class="ff-checkbox">'
            . '<input type="hidden" name="paused[site]" value="0" form="controls" disabled="disabled">'
            . '<input id="paused-site" type="checkbox" name="paused[site]" value="1" class="ff-checkbox__input" form="controls" disabled="disabled" role="switch">'
            . '<label for="paused-site" class="ff-checkbox__label">Pause</label></div></div>',
            '<x-form-fields::checkbox name="paused[site]" label="Pause" form="controls" disabled role="switch" />',
        );
    }

    /** A list's box posts no `0`, which would join the values ticked; any box may go without one. */
    public function test_a_checkbox_without_its_untick(): void
    {
        $this->assertHtml(
            '<div class="ff-field ff-field--checkbox"><div class="ff-checkbox">'
            . '<input id="tags" type="checkbox" name="tags[]" value="php" class="ff-checkbox__input">'
            . '<label for="tags" class="ff-checkbox__label">PHP</label></div></div>'
            . '<div class="ff-field ff-field--checkbox"><div class="ff-checkbox">'
            . '<input id="remember" type="checkbox" name="remember" value="1" class="ff-checkbox__input">'
            . '<label for="remember" class="ff-checkbox__label">Remember me</label></div></div>',
            '<x-form-fields::checkbox name="tags[]" value="php" label="PHP" /><x-form-fields::checkbox name="remember" label="Remember me" :posts-untick="false" />',
        );
    }

    public function test_a_lists_checkbox_refuses_an_untick(): void
    {
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('[tags[]] is a list: a hidden 0 would join the values ticked.');

        Blade::render('<x-form-fields::checkbox name="tags[]" value="php" label="PHP" :posts-untick="true" />');
    }

    /** A settings toggle (laravel-settings' `inputAttributes()`: a checkbox of value `1`). */
    public function test_a_packages_toggle(): void
    {
        $this->assertHtml(
            '<div class="ff-field ff-field--checkbox"><div class="ff-checkbox"><input type="hidden" name="settings[on]" value="0">'
            . '<input id="settings-on" type="checkbox" name="settings[on]" value="1" checked="checked" class="ff-checkbox__input">'
            . '<label for="settings-on" class="ff-checkbox__label">On</label></div></div>',
            '<x-form-fields::checkbox name="settings.on" label="On" :checked="true" :control="$control" />',
            ['control' => new ComponentAttributeBag(['type' => 'checkbox', 'value' => '1'])],
        );
    }

    public function test_clean_radios(): void
    {
        $this->assertHtml(
            '<fieldset role="radiogroup" class="ff-field ff-field--radios"><legend class="ff-legend">Payout method</legend>'
            . '<div class="ff-radios">'
            . '<div class="ff-radios__item"><input id="method" type="radio" name="method" value="paypal" class="ff-radios__input" required="required">'
            . '<label for="method" class="ff-radios__label">PayPal</label></div>'
            . '<div class="ff-radios__item"><input id="method-2" type="radio" name="method" value="card" checked="checked" class="ff-radios__input" required="required">'
            . '<label for="method-2" class="ff-radios__label">Card</label></div>'
            . '<div class="ff-radios__item"><input id="method-3" type="radio" name="method" value="crypto" class="ff-radios__input" required="required">'
            . '<label for="method-3" class="ff-radios__label">Crypto</label></div>'
            . '</div></fieldset>',
            '<x-form-fields::radios name="method" legend="Payout method" :options="[\'paypal\' => \'PayPal\', \'card\' => \'Card\', \'crypto\' => \'Crypto\']" value="card" required />',
        );
    }

    /** A refused group marks its fieldset, as ARIA marks no radio; its first radio takes the field's id, the summary's link. */
    public function test_refused_hinted_radios_of_a_backed_enum(): void
    {
        $this->shareErrors(['method' => 'Choose how to be paid.']);

        $this->assertHtml(
            '<fieldset role="radiogroup" aria-invalid="true" aria-describedby="method-hint method-error" class="ff-field ff-field--radios ff-field--error picker">'
            . '<legend class="ff-legend">Payout method</legend>'
            . '<div id="method-hint" class="ff-hint">Where your money goes.</div>'
            . '<p id="method-error" class="ff-error"><span class="ff-visually-hidden">Error:</span> Choose how to be paid.</p>'
            . '<div class="ff-radios">'
            . '<div class="ff-radios__item"><input id="method" type="radio" name="method" value="paypal" class="ff-radios__input">'
            . '<label for="method" class="ff-radios__label">PayPal</label></div>'
            . '<div class="ff-radios__item"><input id="method-2" type="radio" name="method" value="crypto" checked="checked" class="ff-radios__input">'
            . '<label for="method-2" class="ff-radios__label">Crypto</label></div>'
            . '</div></fieldset>',
            '<x-form-fields::radios name="method" legend="Payout method" :options="$cases" :value="$chosen" class="picker"><x-slot:hint>Where your money goes.</x-slot:hint></x-form-fields::radios>',
            ['cases' => Payout::cases(), 'chosen' => Payout::crypto],
        );
    }

    public function test_radios_come_back_as_the_refused_submit_left_them(): void
    {
        $this->flashOldInput(['method' => 'paypal']);

        $this->assertHtml(
            '<fieldset role="radiogroup" class="ff-field ff-field--radios"><legend class="ff-legend">Method</legend><div class="ff-radios">'
            . '<div class="ff-radios__item"><input id="method" type="radio" name="method" value="paypal" checked="checked" class="ff-radios__input">'
            . '<label for="method" class="ff-radios__label">PayPal</label></div>'
            . '<div class="ff-radios__item"><input id="method-2" type="radio" name="method" value="crypto" class="ff-radios__input">'
            . '<label for="method-2" class="ff-radios__label">Crypto</label></div>'
            . '</div></fieldset>',
            '<x-form-fields::radios name="method" legend="Method" :options="$cases" :value="$chosen" />',
            ['cases' => Payout::cases(), 'chosen' => Payout::crypto],
        );
    }

    /** Radios of the page's own layout, by the slot: each an `<x-form-fields::radio>`, ids by place after a named bag's name. */
    public function test_radios_of_the_slot(): void
    {
        $this->shareErrors(['method' => 'Choose one.'], 'payout');

        $this->assertHtml(
            '<fieldset role="radiogroup" aria-invalid="true" aria-describedby="payout-method-error" class="ff-field ff-field--radios ff-field--error">'
            . '<legend class="ff-legend"><span class="label">Method</span></legend>'
            . '<p id="payout-method-error" class="ff-error"><span class="ff-visually-hidden">Error:</span> Choose one.</p>'
            . '<label class="card"><input id="payout-method" type="radio" name="method" value="paypal" aria-describedby="paypal-terms" class="ff-radios__input"> PayPal</label>'
            . '<label class="card"><input id="payout-method-2" type="radio" name="method" value="crypto" checked="checked" class="ff-radios__input"> Crypto</label>'
            . '</fieldset>',
            '<x-form-fields::radios name="method" bag="payout"><x-slot:legend><span class="label">Method</span></x-slot:legend>'
            . '<label class="card"><x-form-fields::radio name="method" bag="payout" :position="1" value="paypal" aria-describedby="paypal-terms" /> PayPal</label>'
            . '<label class="card"><x-form-fields::radio name="method" bag="payout" :position="2" value="crypto" checked /> Crypto</label>'
            . '</x-form-fields::radios>',
        );
    }

    public function test_radios_need_a_legend_and_radios_from_one_place(): void
    {
        foreach ([
            '<x-form-fields::radios name="method" :options="[\'a\' => \'A\']" />'                                                                                                     => 'need a legend',
            '<x-form-fields::radios name="method" legend="Method" />'                                                                                                                 => 'from the options or from the slot',
            '<x-form-fields::radios name="method" legend="Method" :options="[\'a\' => \'A\']"><x-form-fields::radio name="method" :position="1" value="a" /></x-form-fields::radios>' => 'from the options or from the slot',
        ] as $blade => $message) {
            $this->assertStringContainsString($message, $this->refusal($blade));
        }
    }

    public function test_a_case_with_no_label_is_refused(): void
    {
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('A radio of ' . Tone::class . ' needs its case labelled');

        Blade::render('<x-form-fields::radios name="tone" legend="Tone" :options="$cases" />', ['cases' => Tone::cases()]);
    }

    /** The error line alone, for a widget no control builds: by name, or by an error already read; nothing unrefused. */
    public function test_an_error_line(): void
    {
        $this->shareErrors(['cf-turnstile-response' => 'Solve the CAPTCHA.']);

        $this->assertHtml(
            '<p id="captcha-error" class="ff-error" data-captcha-error="data-captcha-error"><span class="ff-visually-hidden">Error:</span> Solve the CAPTCHA.</p>',
            '<x-form-fields::error name="cf-turnstile-response" id="captcha" data-captcha-error />',
        );
        $this->assertHtml(
            '<p id="rates-error" class="ff-error"><span class="ff-visually-hidden">Error:</span> Fix the list.</p>',
            '<x-form-fields::error :error="$error" />',
            ['error' => new FieldError('rates', 'rates', 'Fix the list.')],
        );
        $this->assertHtml('', '<x-form-fields::error name="email" />');
    }

    public function test_an_error_line_takes_no_alert_role(): void
    {
        $this->shareErrors(['email' => 'Enter your email.']);
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('takes no role="alert"');

        Blade::render('<x-form-fields::error name="email" role="alert" />');
    }

    public function test_a_summarys_links(): void
    {
        $this->shareErrors(['email' => 'Enter your email.', 'rates.US' => 'Not a number.', 'cf-turnstile-response' => 'Solve the CAPTCHA.']);

        $this->assertHtml(
            '<div class="ff-error-summary form-summary" data-error-summary tabindex="-1">'
            . '<h2 class="ff-error-summary__title">There is a problem</h2><ul class="ff-error-summary__list">'
            . '<li><a href="#email">Enter your email.</a></li><li><a href="#rates-US">Not a number.</a></li><li><a href="#captcha">Solve the CAPTCHA.</a></li>'
            . '</ul></div>',
            '<x-form-fields::error-summary :ids="[\'cf-turnstile-response\' => \'captcha\']" class="form-summary" tabindex="0" />',
        );
    }

    public function test_a_named_bags_summary_and_none_for_a_clean_form(): void
    {
        $this->shareErrors(['email' => 'Taken.'], 'invite');

        $this->assertHtml('', '<x-form-fields::error-summary />');
        $this->assertHtml(
            '<div class="ff-error-summary" data-error-summary tabindex="-1"><h2 class="ff-error-summary__title">There is a problem</h2>'
            . '<ul class="ff-error-summary__list"><li><a href="#invite-email">Taken.</a></li></ul></div>',
            '<x-form-fields::error-summary bag="invite" />',
        );
    }

    /** Two forms sharing the default bag: each summary lists only its own fields. */
    public function test_a_summary_of_some_fields(): void
    {
        $this->shareErrors(['email' => 'Enter your email.', 'name' => 'Enter your name.']);

        $this->assertHtml(
            '<div class="ff-error-summary" data-error-summary tabindex="-1"><h2 class="ff-error-summary__title">There is a problem</h2>'
            . '<ul class="ff-error-summary__list"><li><a href="#email">Enter your email.</a></li></ul></div>',
            '<x-form-fields::error-summary :only="[\'email\']" />',
        );
        $this->assertHtml(
            '<div class="ff-error-summary" data-error-summary tabindex="-1"><h2 class="ff-error-summary__title">There is a problem</h2>'
            . '<ul class="ff-error-summary__list"><li><a href="#name">Enter your name.</a></li></ul></div>',
            '<x-form-fields::error-summary :except="[\'email\']" />',
        );
        $this->assertHtml('', '<x-form-fields::error-summary :only="[\'password\']" />');
    }

    public function test_a_summary_given_only_and_except_throws(): void
    {
        $this->shareErrors(['email' => 'Enter your email.']);
        $this->expectException(ViewException::class);
        $this->expectExceptionMessage('takes `only` or `except`, not both');

        Blade::render('<x-form-fields::error-summary :only="[\'email\']" :except="[\'name\']" />');
    }

    /** A `title` slot words the heading in place of `error-summary.title`; an empty one leaves the default. */
    public function test_a_summarys_title_slot(): void
    {
        $this->shareErrors(['email' => 'Enter your email.']);

        $this->assertHtml(
            '<div class="ff-error-summary" data-error-summary tabindex="-1"><h2 class="ff-error-summary__title">We could not sign you <em>in</em></h2>'
            . '<ul class="ff-error-summary__list"><li><a href="#email">Enter your email.</a></li></ul></div>',
            '<x-form-fields::error-summary><x-slot:title>We could not sign you <em>in</em></x-slot:title></x-form-fields::error-summary>',
        );
        $this->assertHtml(
            '<div class="ff-error-summary" data-error-summary tabindex="-1"><h2 class="ff-error-summary__title">There is a problem</h2>'
            . '<ul class="ff-error-summary__list"><li><a href="#email">Enter your email.</a></li></ul></div>',
            '<x-form-fields::error-summary><x-slot:title> {{-- none --}} </x-slot:title></x-form-fields::error-summary>',
        );
    }

    /**
     * A refusal no field on the page marks: one notice, focused on load as ui-behaviours' fallback, its message as the
     * field's line would say it; the caller's attributes on it, its tabindex the package's; nothing when not refused.
     */
    public function test_a_refusal_by_name(): void
    {
        $this->shareErrors(['token' => ['This link has expired.', 'Ask for a new one.'], 'settings.min' => 'Too low.']);

        $this->assertHtml(
            '<div class="ff-refusal page-notice" id="expired" tabindex="-1" data-focus-invalid-fallback><span class="ff-visually-hidden">Error:</span>'
            . '<p class="ff-refusal__message">This link has expired.</p></div>',
            '<x-form-fields::refusal name="token" class="page-notice" id="expired" tabindex="0" data-focus-invalid-fallback="no" />',
        );
        $this->assertHtml(
            '<div class="ff-refusal" tabindex="-1" data-focus-invalid-fallback><span class="ff-visually-hidden">Error:</span>'
            . '<p class="ff-refusal__message">Too low.</p></div>',
            '<x-form-fields::refusal name="settings[min]" />',
        );
        $this->assertHtml('', '<x-form-fields::refusal name="email" />');
    }

    /** Several keys: a list in the order given, each message once; a named bag or a form's own messages. */
    public function test_a_refusal_of_several_keys_and_bags(): void
    {
        $this->shareErrors(['file-ids' => 'Pick a file.', 'action' => 'Pick an action.', 'folder-ids' => 'Pick a file.', 'name' => 'Enter a name.'], 'files');

        $this->assertHtml(
            '<div class="ff-refusal" tabindex="-1" data-focus-invalid-fallback><span class="ff-visually-hidden">Error:</span>'
            . '<ul class="ff-refusal__list"><li>Pick an action.</li><li>Pick a file.</li></ul></div>',
            '<x-form-fields::refusal :keys="[\'action\', \'file-ids\', \'folder-ids\', \'parent_id\']" bag="files" />',
        );
        $this->assertHtml('', '<x-form-fields::refusal :keys="[\'action\']" />');
        $this->assertHtml('', '<x-form-fields::refusal :keys="[]" bag="files" />');
        $this->assertHtml(
            '<div class="ff-refusal" tabindex="-1" data-focus-invalid-fallback><span class="ff-visually-hidden">Error:</span>'
            . '<p class="ff-refusal__message">The status is not one of the choices.</p></div>',
            '<x-form-fields::refusal name="status" :bag="$own" />',
            ['own' => new MessageBag(['status' => 'The status is not one of the choices.'])],
        );
    }

    /** Given no name or keys, every refusal of the bag, in its order: a page whose forms have no fields. */
    public function test_a_refusal_of_the_whole_bag(): void
    {
        $this->shareErrors(['plan' => 'This plan is no longer offered.', 'tags.1' => 'Not a tag.']);

        $this->assertHtml(
            '<div class="ff-refusal" tabindex="-1" data-focus-invalid-fallback><span class="ff-visually-hidden">Error:</span>'
            . '<ul class="ff-refusal__list"><li>This plan is no longer offered.</li><li>Not a tag.</li></ul></div>',
            '<x-form-fields::refusal />',
        );
        $this->assertHtml('', '<x-form-fields::refusal bag="invite" />');
    }

    /** A message given as is, the slot after it, `live` for one a script inserts, no prefix, and the wrapper. */
    public function test_a_refusals_message_slot_live_prefix_and_wrapper(): void
    {
        $this->assertHtml(
            '<div class="ff-refusal mb-4 compact" data-step="2" role="alert" tabindex="-1" data-focus-invalid-fallback>'
            . '<p class="ff-refusal__message">Too many guesses.</p><div class="ff-refusal__extra"><a href="/start">Start again</a></div></div>',
            '<x-form-fields::refusal :message="$wait" live :prefixed="false" :wrapper="[\'class\' => \'mb-4\', \'data-step\' => \'2\']" class="compact">'
            . '<a href="/start">Start again</a></x-form-fields::refusal>',
            ['wait' => 'Too many guesses.'],
        );
        $this->assertHtml('', '<x-form-fields::refusal :message="null">Never shown.</x-form-fields::refusal>');
        $this->assertHtml(
            '<div class="ff-refusal" tabindex="-1" data-focus-invalid-fallback><span class="ff-visually-hidden">Error:</span>'
            . '<p class="ff-refusal__message">Expired.</p></div>',
            '<x-form-fields::refusal message="Expired."> @if (false) Never. @endif </x-form-fields::refusal>',
        );
    }

    /** One source only; its role is the package's (`live`); its wrapper is for layout. */
    public function test_a_refusal_takes_one_source_no_role_and_a_layout_wrapper(): void
    {
        $this->shareErrors(['token' => 'Expired.']);

        $this->assertStringContainsString('takes one of `name`, `keys` and `message`', $this->refusal('<x-form-fields::refusal name="token" :keys="[\'email\']" />'));
        $this->assertStringContainsString('takes one of `name`, `keys` and `message`', $this->refusal('<x-form-fields::refusal name="token" message="Expired." />'));
        $this->assertStringContainsString('A refusal takes no role', $this->refusal('<x-form-fields::refusal name="token" role="alert" />'));
        $this->assertStringContainsString('A wrapper takes no [aria-label]', $this->refusal('<x-form-fields::refusal name="token" :wrapper="[\'aria-label\' => \'x\']" />'));
    }

    /** Three states: blank for any, `1` for yes, `0` for no, chosen by the list's filter as given. */
    public function test_a_flag_filters_selection(): void
    {
        foreach ([[null, ''], ['', ''], [true, '1'], ['1', '1'], [1, '1'], [false, '0'], ['0', '0'], [0, '0']] as [$value, $chosen]) {
            $options = ['' => 'Any', '1' => 'Yes', '0' => 'No'];

            $this->assertHtml(
                '<div class="ff-field"><label for="active" class="ff-label">Active</label><select id="active" name="active" class="ff-select">'
                . implode('', array_map(
                    static fn (string $option, string $label): string => "<option value=\"{$option}\"" . ($option === $chosen ? ' selected' : '') . ">{$label}</option>",
                    array_map('strval', array_keys($options)),
                    $options,
                ))
                . '</select></div>',
                '<x-form-fields::flag-filter name="active" label="Active" :value="$value" />',
                ['value' => $value],
            );
        }
    }

    /** The caller's words over the translations'; a filter reads no error and no old input, another form's. */
    public function test_a_flag_filters_words_and_what_it_ignores(): void
    {
        $this->shareErrors(['earnings_disabled' => 'Not a choice.']);
        $this->flashOldInput(['earnings_disabled' => '1']);

        $this->assertHtml(
            '<div class="ff-field"><label for="earnings_disabled" class="ff-label ff-visually-hidden">Earnings</label>'
            . '<select id="earnings_disabled" name="earnings_disabled" class="ff-select" data-filter="data-filter">'
            . '<option value="">Earnings</option><option value="1">Disabled</option><option value="0" selected>Enabled</option></select></div>',
            '<x-form-fields::flag-filter name="earnings_disabled" label="Earnings" label-hidden yes="Disabled" no="Enabled" any="Earnings" :value="false" data-filter />',
        );
    }

    /** The wrapper is for layout: the package's classes first, the caller's joined, its other attributes after. */
    public function test_a_wrapper_on_each_group(): void
    {
        $this->shareErrors(['email' => 'Enter your email.']);

        $this->assertHtml(
            '<div class="ff-field ff-field--error col-md-6" data-step="2"><label for="email" class="ff-label">Email</label>'
            . '<p id="email-error" class="ff-error"><span class="ff-visually-hidden">Error:</span> Enter your email.</p>'
            . '<input id="email" type="email" name="email" aria-invalid="true" aria-describedby="email-error" class="ff-input"></div>',
            '<x-form-fields::field name="email" type="email" label="Email" :wrapper="[\'class\' => \'col-md-6\', \'data-step\' => \'2\']" />',
        );
        $this->assertHtml(
            '<div class="ff-field ff-field--checkbox span-2" data-note="Tom &amp; Jerry"><div class="ff-checkbox"><input type="hidden" name="active" value="0">'
            . '<input id="active" type="checkbox" name="active" value="1" class="ff-checkbox__input">'
            . '<label for="active" class="ff-checkbox__label">Active</label></div></div>',
            '<x-form-fields::checkbox name="active" label="Active" :wrapper="$wrapper" />',
            ['wrapper' => new ComponentAttributeBag(['class' => 'span-2', 'data-note' => 'Tom & Jerry'])],
        );
        $this->assertHtml(
            '<fieldset role="radiogroup" class="ff-field ff-field--radios col-12 picker" data-step="3"><legend class="ff-legend">Tone</legend><div class="ff-radios">'
            . '<div class="ff-radios__item"><input id="tone" type="radio" name="tone" value="calm" class="ff-radios__input"><label for="tone" class="ff-radios__label">Calm</label></div>'
            . '</div></fieldset>',
            '<x-form-fields::radios name="tone" legend="Tone" :options="[\'calm\' => \'Calm\']" :wrapper="[\'class\' => \'col-12\', \'data-step\' => \'3\']" class="picker" />',
        );
        $this->assertHtml(
            '<div class="ff-field col-md-3"><label for="active" class="ff-label">Active</label><select id="active" name="active" class="ff-select">'
            . '<option value="" selected>Any</option><option value="1">Yes</option><option value="0">No</option></select></div>',
            '<x-form-fields::flag-filter name="active" label="Active" :wrapper="[\'class\' => \'col-md-3\']" />',
        );
    }

    /** An id, a role or an aria-* is the control's or the fieldset's: a wrapper that takes one throws. */
    public function test_a_wrapper_takes_no_id_role_or_aria(): void
    {
        foreach (['id', 'role', 'aria-label'] as $name) {
            foreach (['field name="q" label="Q"', 'checkbox name="q" label="Q"', 'radios name="q" legend="Q" :options="[1 => \'One\']"', 'flag-filter name="q" label="Q"'] as $tag) {
                $this->assertStringContainsString(
                    "A wrapper takes no [{$name}]",
                    $this->refusal("<x-form-fields::{$tag} :wrapper=\"\$wrapper\" />", ['wrapper' => [$name => 'x']]),
                );
            }
        }
    }

    /** A label for a composed widget: for the id its control takes, by name, bag and key, or by the control itself. */
    public function test_a_label(): void
    {
        $this->assertHtml(
            '<label for="email" class="ff-label">Email</label>'
            . '<label for="invite-email" class="ff-label ff-visually-hidden" data-x="1">Their email</label>'
            . '<label for="urls-2" class="ff-label">Link 3</label>'
            . '<label for="method-2" class="ff-label">Card</label>',
            '<x-form-fields::label name="email">Email</x-form-fields::label>'
            . '<x-form-fields::label name="email" bag="invite" hidden for="other" data-x="1">Their email</x-form-fields::label>'
            . '<x-form-fields::label name="urls[]" key="urls.2">Link 3</x-form-fields::label>'
            . '<x-form-fields::label :control="$radio">Card</x-form-fields::label>',
            ['radio' => Control::of('method', position: 2, type: 'radio', value: 'card')],
        );
    }

    public function test_a_hint(): void
    {
        $this->assertHtml(
            '<div id="account-hint" class="ff-hint wide" aria-live="polite">Your PayPal email.</div>'
            . '<div id="sign-in-code-hint" class="ff-hint">Six digits.</div>',
            '<x-form-fields::hint name="account" class="wide" aria-live="polite">Your PayPal email.</x-form-fields::hint>'
            . '<x-form-fields::hint :control="$code">Six digits.</x-form-fields::hint>',
            ['code' => Control::of('code', id: 'sign-in-code')],
        );
    }

    public function test_a_label_hint_or_line_needs_its_field(): void
    {
        foreach (['label', 'hint', 'error'] as $tag) {
            $this->assertStringContainsString('needs its field', $this->refusal("<x-form-fields::{$tag}>Text</x-form-fields::{$tag}>"));
        }
    }

    /**
     * A one-off widget composed of the primitives (the README's): the label, the hint and the line the package's, the
     * widget's own element taking the control's attributes, so its marks and its refill stay the package's.
     */
    public function test_a_composed_widget(): void
    {
        $this->shareErrors(['account' => 'Enter a PayPal email.']);
        $this->flashOldInput(['account' => 'me@']);

        $this->assertHtml(
            '<div class="ff-field ff-field--error"><label for="account" class="ff-label">Account</label>'
            . '<div id="account-hint" class="ff-hint" aria-live="polite">Your PayPal email.</div>'
            . '<p id="account-error" class="ff-error"><span class="ff-visually-hidden">Error:</span> Enter a PayPal email.</p>'
            . '<input id="account" type="text" name="account" value="me@" aria-invalid="true" aria-describedby="account-hint account-error" class="ff-input" dir="ltr" data-clear-on="method"></div>',
            <<<'BLADE'
                @php($account = FormFields\Control::of('account', value: 'stored@'))
                <div class="ff-field ff-field--error">
                    <x-form-fields::label :control="$account">Account</x-form-fields::label>
                    <x-form-fields::hint :control="$account" aria-live="polite">Your PayPal email.</x-form-fields::hint>
                    <x-form-fields::error :control="$account" />
                    <input {{ $account->attributes(new Illuminate\View\ComponentAttributeBag(['class' => 'ff-input', 'dir' => 'ltr', 'data-clear-on' => 'method']), hinted: true) }}>
                </div>
                BLADE,
        );
    }

    /** The words are the app's locale's, each key in every locale the package ships. */
    public function test_the_words_in_the_apps_locale(): void
    {
        App::setLocale('fr');
        $this->shareErrors(['email' => 'Adresse invalide.']);

        $this->assertHtml(
            '<div class="ff-error-summary" data-error-summary tabindex="-1"><h2 class="ff-error-summary__title">Il y a un problème</h2>'
            . '<ul class="ff-error-summary__list"><li><a href="#email">Adresse invalide.</a></li></ul></div>'
            . '<p id="email-error" class="ff-error"><span class="ff-visually-hidden">Erreur :</span> Adresse invalide.</p>'
            . '<div class="ff-refusal" tabindex="-1" data-focus-invalid-fallback><span class="ff-visually-hidden">Erreur :</span>'
            . '<p class="ff-refusal__message">Adresse invalide.</p></div>',
            '<x-form-fields::error-summary /><x-form-fields::error name="email" /><x-form-fields::refusal name="email" />',
        );
    }

    public function test_every_locale_has_the_same_keys(): void
    {
        $keysOf = static function (string $locale): array {
            $lines = require __DIR__ . "/../lang/{$locale}/messages.php";

            return is_array($lines) ? array_keys(Arr::dot($lines)) : [];
        };
        $english = $keysOf('en');

        foreach (['ar', 'es', 'fr'] as $locale) {
            $this->assertSame($english, $keysOf($locale), "lang/{$locale}");
        }

        $this->assertSame(['ar', 'en', 'es', 'fr'], array_values(array_diff(scandir(__DIR__ . '/../lang') ?: [], ['.', '..'])));
    }

    /**
     * Why the component refused to render, failing if it drew.
     *
     * @param  array<string, mixed>  $data
     */
    private function refusal(string $blade, array $data = []): string
    {
        try {
            Blade::render($blade, $data);
        } catch (Throwable $e) {
            return $e->getMessage();
        }

        $this->fail("Drawn: {$blade}");
    }

    /**
     * The exact markup, whitespace between tags dropped: the view's indents are layout, not the promise.
     *
     * @param  array<string, mixed>  $data
     */
    private function assertHtml(string $expected, string $blade, array $data = []): void
    {
        $this->assertSame($expected, trim((string)preg_replace('/>\s+</', '><', Blade::render($blade, $data))));
    }
}
