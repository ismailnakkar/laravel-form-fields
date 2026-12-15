<?php

declare(strict_types=1);

namespace FormFields\Tests;

use FormFields\FieldError;
use Illuminate\Support\MessageBag;
use Illuminate\View\ComponentAttributeBag;
use InvalidArgumentException;

final class FieldErrorTest extends TestCase
{
    public function test_no_shared_errors_is_no_refusal(): void
    {
        $error = FieldError::of('url');

        $this->assertFalse($error->refused());
        $this->assertNull($error->message);
    }

    public function test_another_fields_error_is_no_refusal(): void
    {
        $this->shareErrors(['title' => 'The title is too long.']);

        $this->assertFalse(FieldError::of('url')->refused());
    }

    public function test_a_refused_field_in_the_shared_bag(): void
    {
        $this->shareErrors(['url' => 'The URL is not valid.']);

        $error = FieldError::of('url');

        $this->assertTrue($error->refused());
        $this->assertSame(['url', 'url', 'The URL is not valid.'], [$error->key, $error->id, $error->message]);
    }

    public function test_a_bracket_name_reads_its_dotted_key(): void
    {
        $this->shareErrors(['rates.US' => 'The rate must be a number.']);

        $error = FieldError::of('rates[US]');

        $this->assertSame(['rates.US', 'rates-US', 'The rate must be a number.'], [$error->key, $error->id, $error->message]);
    }

    /** An array field's own error comes first: both would be said on its one line. */
    public function test_an_array_fields_own_error_first_then_its_first_items(): void
    {
        $this->shareErrors(['tags.2' => 'Tag 3 is too long.', 'tags' => 'At most five tags.']);
        $this->assertSame('At most five tags.', FieldError::of('tags[]')->message);

        $this->shareErrors(['tags.2' => 'Tag 3 is too long.', 'tags.1' => 'Tag 2 is too long.']);
        $this->assertSame('Tag 3 is too long.', FieldError::of('tags[]')->message);
    }

    /** A page with two forms sharing a field name: each reads its own bag, and their ids never meet. */
    public function test_a_named_bag_is_read_alone_and_names_the_id(): void
    {
        $this->shareErrors(['email' => 'Taken.'], 'invite');

        $invite = FieldError::of('email', bag: 'invite');
        $this->assertSame(['Taken.', 'invite-email'], [$invite->message, $invite->id]);
        $this->assertFalse(FieldError::of('email')->refused());
        $this->assertSame('email', FieldError::of('email')->id);
    }

    /** One form among many sharing field names (a dialog per row) passes its own messages, and its own id. */
    public function test_a_forms_own_messages_stand_in_for_the_shared_bag(): void
    {
        $this->shareErrors(['name' => 'Another form\'s refusal.']);

        $this->assertFalse(FieldError::of('name', 'row-7-name', new MessageBag)->refused());

        $own = FieldError::of('name', bag: new MessageBag(['name' => 'Too long.']));
        $this->assertSame(['Too long.', 'name'], [$own->message, $own->id]);
    }

    public function test_the_ids_are_made_from_the_controls(): void
    {
        $error = FieldError::of('rates[US]', 'rate');

        $this->assertSame(['rate', 'rate-error', 'rate-hint'], [$error->id, $error->lineId(), $error->hintId()]);
        $this->assertSame(['rates-US-error', 'rates-US-hint'], [FieldError::of('rates[US]')->lineId(), FieldError::of('rates[US]')->hintId()]);
    }

    /** GOV.UK's order: the ids given in their order, then the hint, then the error line when refused, each once. */
    public function test_the_described_by_order(): void
    {
        $refused = new FieldError('password', 'password', 'Too short.');

        $this->assertSame('renew password-note password-hint password-error', $refused->describedBy(true, 'renew', null, '', 'password-note'));
        $this->assertSame('renew password-hint password-error', $refused->describedBy(true, 'renew', 'password-hint'));
        $this->assertSame('password-error', $refused->describedBy());
        $this->assertSame('renew password-error', $refused->describedBy(false, 'renew'));
    }

    public function test_the_described_by_without_a_refusal(): void
    {
        $error = new FieldError('password', 'password', null);

        $this->assertSame('password-hint', $error->describedBy(true));
        $this->assertNull($error->describedBy());
        $this->assertNull($error->describedBy(false, null));
    }

    /** ARIA takes aria-invalid on a radiogroup, never on a radio: the group's container is marked instead. */
    public function test_a_refused_radio_group(): void
    {
        $this->shareErrors(['method' => 'Pick a method.']);

        $this->assertSame(
            'role="radiogroup" aria-invalid="true" aria-describedby="method-hint method-error" class="picker"',
            (string)FieldError::of('method')->radioGroupAttributes(new ComponentAttributeBag(['class' => 'picker']), hinted: true),
        );
    }

    public function test_a_radio_group_not_refused(): void
    {
        $this->assertSame('role="radiogroup"', (string)FieldError::of('method')->radioGroupAttributes());
    }

    /** The role is the group's: a caller's would make aria-invalid one ARIA does not take. */
    public function test_a_radio_groups_role_and_marks_are_its_own(): void
    {
        $this->shareErrors(['method' => 'Pick a method.']);

        $attributes = new ComponentAttributeBag(['role' => 'group', 'aria-invalid' => 'false', 'aria-describedby' => 'method-note']);

        $this->assertSame(
            'role="radiogroup" aria-invalid="true" aria-describedby="method-note method-error"',
            (string)FieldError::of('method')->radioGroupAttributes($attributes),
        );
    }

    /** The group's id and name are no tie of the core's: a caller's stay. */
    public function test_a_radio_group_keeps_the_callers_id_and_name(): void
    {
        $this->assertSame(
            'role="radiogroup" id="method-group" name="methods"',
            (string)FieldError::of('method')->radioGroupAttributes(new ComponentAttributeBag(['id' => 'method-group', 'name' => 'methods'])),
        );
    }

    public function test_the_line_takes_its_id_then_the_callers_attributes(): void
    {
        $line = FieldError::of('email', 'sign-in-email')->lineAttributes(new ComponentAttributeBag(['class' => 'field-error', 'id' => 'mine']));

        $this->assertSame('id="sign-in-email-error" class="field-error"', (string)$line);
    }

    /** The control's aria-describedby reads the line; an alert would say it a second time. */
    public function test_the_line_refuses_an_alert_role(): void
    {
        $this->expectException(InvalidArgumentException::class);

        FieldError::of('email')->lineAttributes(new ComponentAttributeBag(['role' => 'alert']));
    }

    public function test_the_ids_are_escaped(): void
    {
        $error = new FieldError('a', 'a"&b', 'No.');

        $this->assertSame('id="a&quot;&amp;b-error"', (string)$error->lineAttributes());
        $this->assertSame('role="radiogroup" aria-invalid="true" aria-describedby="a&quot;&amp;b-error"', (string)$error->radioGroupAttributes());
    }
}
