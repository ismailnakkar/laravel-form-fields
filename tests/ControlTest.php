<?php

declare(strict_types=1);

namespace FormFields\Tests;

use FormFields\Control;
use FormFields\ControlType;
use FormFields\Element;
use FormFields\Option;
use FormFields\Tests\Fixtures\Tone;
use Illuminate\Support\MessageBag;
use Illuminate\Support\Stringable;
use Illuminate\View\ComponentAttributeBag;
use InvalidArgumentException;
use ValueError;

final class ControlTest extends TestCase
{
    public function test_an_inputs_own_attributes_in_their_order(): void
    {
        $this->assertSame(
            'id="balance" type="text" name="balance" value="12.500000000"',
            (string)Control::of('balance', value: '12.500000000')->attributes(),
        );
    }

    public function test_an_input_with_no_value_has_no_value_attribute(): void
    {
        $this->assertSame('id="email" type="email" name="email"', (string)Control::of('email', type: 'email')->attributes());
    }

    /** A dotted name is an array field: it posts in brackets and keeps its key for its id, error and old input. */
    public function test_a_dotted_name_posts_in_brackets(): void
    {
        $control = Control::of('settings.min', value: 5);

        $this->assertSame('id="settings-min" type="text" name="settings[min]" value="5"', (string)$control->attributes());
        $this->assertSame('settings.min', $control->name->key);
    }

    public function test_a_given_id_is_the_controls_and_its_lines(): void
    {
        $control = Control::of('email', id: 'sign-in-email');

        $this->assertSame(['sign-in-email', 'sign-in-email-error', 'sign-in-email-hint'], [$control->id, $control->error->lineId(), $control->error->hintId()]);
    }

    public function test_a_select_and_a_textarea_take_no_type_or_value_attribute(): void
    {
        $this->assertSame('id="level" name="level"', (string)Control::of('level', type: 'select', value: '1')->attributes());

        $textarea = Control::of('about', type: ControlType::textarea, value: 'Hello');
        $this->assertSame('id="about" name="about"', (string)$textarea->attributes());
        $this->assertSame('Hello', $textarea->value);
    }

    public function test_the_element_each_type_is_drawn_as(): void
    {
        $this->assertSame(Element::select, ControlType::select->element());
        $this->assertSame(Element::textarea, ControlType::textarea->element());
        $this->assertSame(Element::input, ControlType::datetimeLocal->element());
        $this->assertSame('datetime-local', ControlType::datetimeLocal->value);
    }

    public function test_an_unknown_type_is_refused(): void
    {
        $this->expectException(ValueError::class);

        Control::of('email', type: 'e-mail');
    }

    public function test_a_refused_control_is_marked_and_described_by_its_line(): void
    {
        $this->shareErrors(['email' => 'Enter a valid email address.']);

        $control = Control::of('email', type: 'email', value: 'a@');

        $this->assertSame(
            'id="email" type="email" name="email" value="a@" aria-invalid="true" aria-describedby="email-error" class="form-input" required="required"',
            (string)$control->attributes(new ComponentAttributeBag(['class' => 'form-input', 'required' => true])),
        );
        $this->assertSame('Enter a valid email address.', $control->error->message);
    }

    public function test_a_control_not_refused_carries_no_mark(): void
    {
        $this->shareErrors(['other' => 'Not this field.']);

        $this->assertSame('id="email" type="text" name="email"', (string)Control::of('email')->attributes());
    }

    /** GOV.UK's order: the caller's own ids, then the hint, then the error line. */
    public function test_the_callers_ids_then_the_hint_then_the_error_line(): void
    {
        $this->shareErrors(['message' => 'Write a few more words.']);
        $attributes = new ComponentAttributeBag(['aria-describedby' => 'message-note']);

        $this->assertSame(
            'id="message" name="message" aria-invalid="true" aria-describedby="message-note message-hint message-error"',
            (string)Control::of('message', type: 'textarea')->attributes($attributes, hinted: true),
        );
        $this->assertSame(
            'id="note" name="note" aria-describedby="message-note note-hint"',
            (string)Control::of('note', type: 'textarea')->attributes($attributes, hinted: true),
        );
    }

    /** The ties to the label and the lines are the control's: a caller's never replace them. */
    public function test_a_callers_own_attributes_never_replace_the_controls(): void
    {
        $attributes = new ComponentAttributeBag([
            'id' => 'other', 'type' => 'number', 'name' => 'other', 'value' => 'x', 'aria-invalid' => 'false', 'placeholder' => 'you@example.com',
        ]);

        $this->assertSame(
            'id="email" type="email" name="email" value="a@b.c" placeholder="you@example.com"',
            (string)Control::of('email', type: 'email', value: 'a@b.c')->attributes($attributes),
        );
    }

    public function test_a_named_bag_is_read_only_by_a_control_that_names_it(): void
    {
        $this->shareErrors(['code' => 'That code is not valid.'], 'confirm');

        $this->assertFalse(Control::of('code')->error->refused());

        $named = Control::of('code', bag: 'confirm');
        $this->assertSame(['confirm-code', 'That code is not valid.'], [$named->id, $named->error->message]);
    }

    public function test_a_forms_own_messages_stand_in_for_the_shared_bag(): void
    {
        $this->shareErrors(['name' => 'Another form\'s refusal.']);

        $this->assertFalse(Control::of('name', id: 'row-7-name', bag: new MessageBag)->error->refused());
    }

    /** A list's filter no form refuses, or a page that says its errors elsewhere: never marked. */
    public function test_a_control_that_reads_no_error_is_never_marked(): void
    {
        $this->shareErrors(['status' => 'Pick a status.']);

        $control = Control::of('status', readsError: false);

        $this->assertFalse($control->error->refused());
        $this->assertSame('id="status" type="text" name="status"', (string)$control->attributes());
    }

    /** One row of a `urls[]` list: it posts as the list, its error, old input and id are the row's. */
    public function test_a_lists_row_reads_its_own_key(): void
    {
        $this->shareErrors(['urls.1' => 'Not a link.']);
        $this->flashOldInput(['urls' => ['https://a.test', 'https://b.test']]);

        $control = Control::of('urls[]', key: 'urls.1');

        $this->assertSame(
            'id="urls-1" type="text" name="urls[]" value="https://b.test" aria-invalid="true" aria-describedby="urls-1-error"',
            (string)$control->attributes(),
        );
    }

    /** laravel-settings' input attributes: their type is the control's, the rest sit under the caller's. */
    public function test_a_packages_attributes_set_the_type_and_sit_under_the_callers(): void
    {
        $package = new ComponentAttributeBag(['type' => 'number', 'min' => 0, 'max' => 100, 'inputmode' => 'decimal', 'class' => 'num']);
        $control = Control::of('settings[earning][rate]', value: '5', control: $package);

        $this->assertSame(ControlType::number, $control->type);
        $this->assertSame(
            'id="settings-earning-rate" type="number" name="settings[earning][rate]" value="5" min="0" max="10" inputmode="decimal" class="num wide"',
            (string)$control->attributes(new ComponentAttributeBag(['max' => '10', 'class' => 'wide'])),
        );
    }

    /** A toggle's value is the package's; the ties to the label and lines stay the control's. */
    public function test_a_packages_value_is_the_controls_and_its_ties_are_not(): void
    {
        $package = new ComponentAttributeBag(['type' => 'checkbox', 'value' => '1', 'id' => 'theirs', 'name' => 'theirs', 'aria-invalid' => 'false']);

        $this->assertSame(
            'id="settings-links-enabled" type="checkbox" name="settings[links][enabled]" value="1"',
            (string)Control::of('settings.links.enabled', control: $package)->attributes(),
        );
    }

    /** The control's own and a package's values are raw, so they are escaped; a caller's come escaped from Blade. */
    public function test_the_controls_and_a_packages_values_are_escaped(): void
    {
        $this->assertSame(
            'id="q" type="text" name="q" value="&quot;&gt;&lt;b&gt;" pattern="a&amp;b" class="a&amp;b" data-x="&amp;"',
            (string)Control::of('q', value: '"><b>', control: new ComponentAttributeBag(['pattern' => 'a&b', 'class' => 'a&b']))
                ->attributes(new ComponentAttributeBag(['data-x' => '&amp;'])),
        );
    }

    public function test_a_value_as_text(): void
    {
        $this->assertSame('calm', Control::of('tone', value: Tone::calm)->value);
        $this->assertSame('0', Control::of('flag', value: false)->value);
        $this->assertSame('1', Control::of('flag', value: true)->value);
        $this->assertSame('7', Control::of('count', value: 7)->value);
        $this->assertSame('1.5', Control::of('rate', value: 1.5)->value);
        $this->assertSame('12.50', Control::of('amount', value: new Stringable('12.50'))->value);
        $this->assertNull(Control::of('tags', value: ['a'])->value);
        $this->assertNull(Control::of('title')->value);
    }

    public function test_old_input_refills_a_control_over_its_default(): void
    {
        $this->flashOldInput(['title' => 'Posted', 'about' => 'Posted text', 'level' => '2', 'settings' => ['min' => '7.5']]);

        $this->assertSame('Posted', Control::of('title', value: 'Saved')->value);
        $this->assertSame('Posted text', Control::of('about', type: 'textarea', value: 'Saved')->value);
        $this->assertSame('2', Control::of('level', type: 'select', value: '1', options: [1 => 'One', 2 => 'Two'])->value);
        $this->assertSame('7.5', Control::of('settings.min', value: '5')->value);
        $this->assertSame('7.5', Control::of('settings[min]', value: '5')->value);
    }

    public function test_a_control_not_posted_back_shows_its_default(): void
    {
        $this->flashOldInput(['title' => 'Posted']);

        $this->assertSame('Saved', Control::of('subtitle', value: 'Saved')->value);
    }

    /** Emptied before the refused save: ConvertEmptyStringsToNull flashes a null, which stays blank, never the stored value. */
    public function test_a_control_cleared_before_a_refused_save_comes_back_blank(): void
    {
        $this->flashOldInput(['subtitle' => null, 'role' => null]);

        $this->assertNull(Control::of('subtitle', value: 'Saved subtitle')->value);
        $this->assertSame(
            ['' => true, 'admin' => false],
            self::chosen(Control::of('role', type: 'select', value: 'admin', options: ['admin' => 'Admin'], blank: 'Any')),
        );
    }

    /** `name[]=x` flashes an array back: it reads as no text, never as the default and never as a TypeError. */
    public function test_an_array_flashed_back_reads_as_no_text(): void
    {
        $this->flashOldInput(['title' => ['x']]);

        $control = Control::of('title', value: 'Saved');

        $this->assertNull($control->value);
        $this->assertSame('id="title" type="text" name="title"', (string)$control->attributes());
    }

    public function test_a_password_or_a_one_time_code_is_never_refilled(): void
    {
        $this->flashOldInput(['password' => 'secret', 'code' => '000000']);

        $this->assertNull(Control::of('password', type: 'password')->value);
        $this->assertNull(Control::of('code', oneTimeCode: true)->value);
        $this->assertSame('id="code" type="text" name="code"', (string)Control::of('code', oneTimeCode: true)->attributes());
    }

    /** One dialog per row sharing field names: only the refused row's form takes the old input back. */
    public function test_a_control_whose_form_was_not_the_refused_one_is_not_refilled(): void
    {
        $this->flashOldInput(['name' => 'Typed in row 7']);

        $this->assertSame('Row 8', Control::of('name', id: 'row-8-name', value: 'Row 8', refills: false)->value);
        $this->assertSame('Typed in row 7', Control::of('name', id: 'row-7-name', value: 'Row 7')->value);
    }

    /** A checkbox's or a radio's value is the page's: a group's other choices never take the one posted. */
    public function test_a_choice_keeps_its_own_value(): void
    {
        $this->flashOldInput(['plan' => 'yearly', 'agree' => 'on']);

        $this->assertSame('monthly', Control::of('plan', position: 1, type: 'radio', value: 'monthly')->value);
        $this->assertSame('1', Control::of('agree', type: 'checkbox', value: '1')->value);
    }

    /** GOV.UK's radio ids: the first radio takes the field's id, so a summary's link reaches it; the next `{id}-2`. */
    public function test_a_radios_id_is_its_place_in_its_group(): void
    {
        $this->assertSame(['method', 'method-2', 'method-3'], [
            Control::of('method', position: 1, type: 'radio', value: 'paypal')->id,
            Control::of('method', position: 2, type: 'radio', value: 'card')->id,
            Control::of('method', position: 3, type: 'radio', value: 'crypto')->id,
        ]);

        $second = Control::of('method', id: 'pay-method', position: 2, type: 'radio', value: 'card');
        $this->assertSame('id="pay-method-2" type="radio" name="method" value="card"', (string)$second->attributes());
        $this->assertSame(['pay-method', 'pay-method-error', 'pay-method-hint'], [$second->error->id, $second->error->lineId(), $second->error->hintId()]);
    }

    /** A radio is never drawn alone: its id is its place in its group, so a radio given none is refused. */
    public function test_a_radio_needs_its_position(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Control::of('method', type: 'radio', value: 'paypal');
    }

    public function test_a_position_is_a_radios_alone(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Control::of('email', position: 2);
    }

    public function test_a_position_starts_at_one(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Control::of('method', position: 0, type: 'radio');
    }

    public function test_only_a_checkbox_or_a_radio_is_checked(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Control::of('email', checked: true);
    }

    public function test_a_box_is_ticked_as_given_when_no_submit_was_refused(): void
    {
        $ticked = Control::of('agree', type: 'checkbox', value: '1', checked: true);

        $this->assertTrue($ticked->checked);
        $this->assertSame('id="agree" type="checkbox" name="agree" value="1" checked="checked"', (string)$ticked->attributes());
        $this->assertSame('id="agree" type="checkbox" name="agree" value="1"', (string)Control::of('agree', type: 'checkbox', value: '1')->attributes());
        $this->assertFalse(Control::of('title', value: 'Saved')->checked);
    }

    /** A refused submit's choice comes back, its value compared as text: a group's other choices never take it. */
    public function test_a_refused_submit_ticks_the_box_whose_value_it_posted(): void
    {
        $this->flashOldInput(['plan' => 'yearly', 'agree' => '1', 'tone' => 'loud']);

        $this->assertTrue(Control::of('plan', position: 2, type: 'radio', value: 'yearly')->checked);
        $this->assertFalse(Control::of('plan', position: 1, type: 'radio', value: 'monthly', checked: true)->checked);
        $this->assertTrue(Control::of('agree', type: 'checkbox', value: true)->checked);
        $this->assertTrue(Control::of('tone', position: 1, type: 'radio', value: Tone::loud)->checked);
        $this->assertSame('id="plan-2" type="radio" name="plan" value="yearly" checked="checked"', (string)Control::of('plan', position: 2, type: 'radio', value: 'yearly')->attributes());
    }

    /** Stored as ticked, unticked by the person, refused: an unticked box posts nothing, so it comes back unticked. */
    public function test_a_box_unticked_before_a_refused_save_comes_back_unticked(): void
    {
        $this->flashOldInput(['title' => 'Posted']);

        $control = Control::of('agree', type: 'checkbox', value: '1', checked: true);

        $this->assertFalse($control->checked);
        $this->assertSame('id="agree" type="checkbox" name="agree" value="1"', (string)$control->attributes());
    }

    /** A hidden `0` before a checkbox posts in its place when unticked; the box's own value when ticked. */
    public function test_a_hidden_zero_before_a_checkbox(): void
    {
        $this->flashOldInput(['agree' => '0']);
        $this->assertFalse(Control::of('agree', type: 'checkbox', value: '1', checked: true)->checked);

        $this->flashOldInput(['agree' => '1']);
        $this->assertTrue(Control::of('agree', type: 'checkbox', value: '1')->checked);
    }

    /** A `name[]` list posts each ticked box's value; a field that is no list never reads an array as ticked. */
    public function test_a_list_ticks_each_box_whose_value_it_posted(): void
    {
        $this->flashOldInput(['tags' => ['news', 'offers'], 'agree' => ['1']]);

        $this->assertSame([true, false, true], [
            Control::of('tags[]', id: 'tags-news', type: 'checkbox', value: 'news')->checked,
            Control::of('tags[]', id: 'tags-tips', type: 'checkbox', value: 'tips', checked: true)->checked,
            Control::of('tags[]', id: 'tags-offers', type: 'checkbox', value: 'offers')->checked,
        ]);
        $this->assertFalse(Control::of('agree', type: 'checkbox', value: '1')->checked);
    }

    /** HTML posts `on` for a box with no value. */
    public function test_a_box_with_no_value_is_ticked_by_on(): void
    {
        $this->flashOldInput(['remember' => 'on']);

        $this->assertTrue(Control::of('remember', type: 'checkbox')->checked);
    }

    /** Another form's refusal, or a one-time code's: the box keeps the default given. */
    public function test_a_box_not_refilled_keeps_its_default(): void
    {
        $this->flashOldInput(['name' => 'Typed in row 7']);

        $this->assertTrue(Control::of('active', id: 'row-8-active', type: 'checkbox', value: '1', checked: true, refills: false)->checked);
        $this->assertTrue(Control::of('trust', type: 'checkbox', value: '1', checked: true, oneTimeCode: true)->checked);
    }

    /** Whether a box is ticked is the control's: a caller's `checked` is dropped. */
    public function test_a_callers_checked_is_dropped(): void
    {
        $this->assertSame(
            'id="agree" type="checkbox" name="agree" value="1"',
            (string)Control::of('agree', type: 'checkbox', value: '1')->attributes(new ComponentAttributeBag(['checked' => true])),
        );
    }

    /** A package's `checked` is the default, as its `value` is; a refused submit still says what was posted. */
    public function test_a_packages_checked_is_the_default(): void
    {
        $package = new ComponentAttributeBag(['type' => 'checkbox', 'value' => '1', 'checked' => true]);

        $this->assertSame(
            'id="settings-links-enabled" type="checkbox" name="settings[links][enabled]" value="1" checked="checked"',
            (string)Control::of('settings.links.enabled', control: $package)->attributes(),
        );

        $this->flashOldInput(['settings' => ['links' => ['enabled' => '0']]]);
        $unticked = Control::of('settings.links.enabled', control: $package);
        $this->assertFalse($unticked->checked);
        $this->assertSame('id="settings-links-enabled" type="checkbox" name="settings[links][enabled]" value="1"', (string)$unticked->attributes());

        $this->flashOldInput(['settings' => ['links' => ['enabled' => '1']]]);
        $this->assertTrue(Control::of('settings.links.enabled', control: new ComponentAttributeBag(['type' => 'checkbox', 'value' => '1']))->checked);
    }

    public function test_a_type_is_checked_only_when_ticked_or_chosen(): void
    {
        $checkable = array_map(static fn (ControlType $type): string => $type->value, array_filter(ControlType::cases(), static fn (ControlType $type): bool => $type->checkable()));
        $positioned = array_map(static fn (ControlType $type): string => $type->value, array_filter(ControlType::cases(), static fn (ControlType $type): bool => $type->takesPosition()));

        $this->assertSame(['checkbox', 'radio'], array_values($checkable));
        $this->assertSame(['radio'], array_values($positioned));
    }

    public function test_a_type_refills_only_what_a_person_enters(): void
    {
        $refilled = array_map(static fn (ControlType $type): string => $type->value, array_filter(ControlType::cases(), static fn (ControlType $type): bool => $type->refills()));

        $this->assertSame(
            ['color', 'date', 'datetime-local', 'email', 'hidden', 'month', 'number', 'range', 'search', 'tel', 'text', 'time', 'url', 'week', 'select', 'textarea'],
            array_values($refilled),
        );
    }

    /** A radio's refusal is its group's; a hidden input is never focused; ARIA takes no aria-invalid on a button. */
    public function test_a_type_that_takes_no_mark_is_never_marked(): void
    {
        $this->shareErrors(['plan' => 'Pick a plan.', 'token' => 'Expired.', 'go' => 'No.']);

        $this->assertSame('id="plan" type="radio" name="plan" value="monthly"', (string)Control::of('plan', position: 1, type: 'radio', value: 'monthly')->attributes());
        $this->assertSame('id="token" type="hidden" name="token" value="abc"', (string)Control::of('token', type: 'hidden', value: 'abc')->attributes());
        $this->assertSame('id="go" type="submit" name="go"', (string)Control::of('go', type: 'submit')->attributes());
        $this->assertFalse(Control::of('plan', position: 1, type: 'radio')->error->refused());
    }

    public function test_a_type_marks_a_refusal_only_where_aria_and_focus_take_it(): void
    {
        $marked = array_map(static fn (ControlType $type): string => $type->value, array_filter(ControlType::cases(), static fn (ControlType $type): bool => $type->marksRefusal()));

        $this->assertSame(
            ['checkbox', 'color', 'date', 'datetime-local', 'email', 'file', 'month', 'number', 'password', 'range', 'search', 'tel', 'text', 'time', 'url', 'week', 'select', 'textarea'],
            array_values($marked),
        );
    }

    /** A checkbox and a file take aria-invalid: a refused one is marked like a text input. */
    public function test_a_refused_checkbox_or_file_is_marked(): void
    {
        $this->shareErrors(['terms' => 'Accept the terms.', 'upload' => 'Too large.']);

        $this->assertSame(
            'id="terms" type="checkbox" name="terms" value="1" aria-invalid="true" aria-describedby="terms-error"',
            (string)Control::of('terms', type: 'checkbox', value: '1')->attributes(),
        );
        $this->assertTrue(Control::of('upload', type: 'file')->error->refused());
    }

    public function test_a_select_lists_its_options_the_blank_one_first(): void
    {
        $control = Control::of('role', type: 'select', value: 'admin', options: ['member' => 'Member', 'admin' => 'Admin'], blank: 'Any');

        $this->assertEquals([new Option('', 'Any', false), new Option('member', 'Member', false), new Option('admin', 'Admin', true)], $control->options);
        $this->assertSame([], Control::of('title', options: ['a' => 'A'])->options);
    }

    /** Nothing chosen stays on the blank option; a case is chosen by its value; a flag's false is the '0' option. */
    public function test_a_select_compares_its_choice_as_text(): void
    {
        $flags = [1 => 'Active', 0 => 'Disabled'];

        $this->assertSame(['' => true, 1 => false, 0 => false], self::chosen(Control::of('active', type: 'select', options: $flags, blank: 'Any')));
        $this->assertSame(['' => false, 1 => true, 0 => false], self::chosen(Control::of('active', type: 'select', value: true, options: $flags, blank: 'Any')));
        $this->assertSame(['' => false, 1 => false, 0 => true], self::chosen(Control::of('active', type: 'select', value: false, options: $flags, blank: 'Any')));
        $this->assertSame(['' => false, 1 => false, 0 => true], self::chosen(Control::of('active', type: 'select', value: 0, options: $flags, blank: 'Any')));
        $this->assertSame(['calm' => false, 'loud' => true], self::chosen(Control::of('tone', type: 'select', value: Tone::loud, options: ['calm' => 'Calm', 'loud' => 'Loud'])));
    }

    /** @return array<array-key, bool> each option's value => whether it is chosen */
    private static function chosen(Control $control): array
    {
        return array_column(array_map(static fn (Option $option): array => [$option->value, $option->selected], $control->options), 1, 0);
    }
}
