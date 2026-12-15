<?php

declare(strict_types=1);

namespace FormFields\Tests;

use Dom\Element as DomElement;
use Dom\HTMLDocument;
use FormFields\Tests\Fixtures\Field;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;

/** The README's app component, rendered through Blade: the core under an app's own markup. */
final class BladeFieldTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        View::addLocation(__DIR__ . '/Fixtures/views');
        Blade::component('field', Field::class);
    }

    public function test_a_refused_field_shows_its_hint_and_its_line_and_names_both(): void
    {
        $this->shareErrors(['message' => 'Write a few more words.']);

        $page = $this->render('<x-field name="message" label="Message" type="textarea" value="No thanks" rows="8"><x-slot:hint>At least 5 words.</x-slot:hint></x-field>');
        $control = $page->getElementById('message');

        $this->assertSame('textarea', $control?->localName);
        $this->assertSame(['true', 'message-hint message-error', '8', 'No thanks'], [
            $control->getAttribute('aria-invalid'), $control->getAttribute('aria-describedby'), $control->getAttribute('rows'), $control->textContent,
        ]);
        $this->assertSame('message', $page->querySelector('label')?->getAttribute('for'));
        $this->assertSame('At least 5 words.', $page->getElementById('message-hint')?->textContent);
        $line = $page->getElementById('message-error');
        $this->assertNotNull($line);
        $this->assertSame(['Error: Write a few more words.', 'field-error'], [$line->textContent, $line->getAttribute('class')]);
        $this->assertFalse($line->hasAttribute('role'));
    }

    /** GOV.UK's order: the label, the hint, the error line, then the control. */
    public function test_a_refused_field_reads_label_hint_line_then_control(): void
    {
        $this->shareErrors(['message' => 'Write a few more words.']);

        $page = $this->render('<x-field name="message" label="Message" type="textarea"><x-slot:hint>At least 5 words.</x-slot:hint></x-field>');

        $this->assertSame(['label', 'message-hint', 'message-error', 'message'], array_map(
            static fn (DomElement $child): string => $child->id !== '' ? $child->id : $child->localName,
            iterator_to_array($page->querySelectorAll('.field > *')),
        ));
    }

    /** A summary and the controls built with the defaults meet: every link reaches its refused control. */
    public function test_a_summarys_links_reach_the_controls_built_with_the_defaults(): void
    {
        $this->shareErrors(['email' => 'Enter your email.', 'settings.min' => 'Too low.', 'rates.US' => 'Not a number.', 'urls.1' => 'Link 2 is not valid.']);

        $page = $this->render(<<<'BLADE'
            <x-error-summary />
            <x-field name="email" label="Email" type="email" />
            <x-field name="settings.min" label="Minimum" type="number" />
            <x-field name="rates[US]" label="US rate" />
            <x-field name="urls[0]" label="Link 1" />
            <x-field name="urls[1]" label="Link 2" />
            BLADE);

        $this->assertSame(['email', 'settings-min', 'rates-US', 'urls-1'], $this->linkedControls($page));
    }

    /** A named bag's summary reaches the controls of the form that names it, never another form's of the same name. */
    public function test_a_named_bags_summary_reaches_its_own_forms_controls(): void
    {
        $this->shareErrors(['email' => 'Taken.'], 'invite');

        $page = $this->render('<x-error-summary bag="invite" /><x-field name="email" label="Your email" /><x-field name="email" label="Their email" bag="invite" />');

        $this->assertSame(['invite-email'], $this->linkedControls($page));
    }

    /** A control given its own id, and a list drawn as one control, are named to the summary. */
    public function test_a_summary_reaches_the_controls_it_is_given_the_ids_of(): void
    {
        $this->shareErrors(['email' => 'Enter your email.', 'tags.1' => 'Tag 2 is too long.', 'tags.2' => 'Tag 3 is too long.']);

        $page = $this->render(<<<'BLADE'
            <x-error-summary :ids="['email' => 'sign-in-email', 'tags[]' => 'tags']" />
            <x-field name="email" id="sign-in-email" label="Email" />
            <x-field name="tags[]" label="Tags" />
            BLADE);

        $this->assertSame(['sign-in-email', 'tags'], $this->linkedControls($page));
        $this->assertSame('Tag 2 is too long.', $page->querySelector('.error-summary a[href="#tags"]')?->textContent);
    }

    /** The exact attributes of a refused, hinted control given an id of the caller's: GOV.UK's order. */
    public function test_a_refused_hinted_controls_attributes_in_full(): void
    {
        $this->shareErrors(['email' => 'Enter a valid email address.']);

        $html = Blade::render('<x-field name="email" type="email" label="Email" value="a@" aria-describedby="email-note" required><x-slot:hint>We never share it.</x-slot:hint></x-field>');

        preg_match('/<input [^>]*>/', $html, $input);
        $this->assertSame(
            '<input id="email" type="email" name="email" value="a@" aria-invalid="true" aria-describedby="email-note email-hint email-error" required="required">',
            $input[0] ?? null,
        );
    }

    /** A refused radio group needs no id named to the summary: its first radio takes the field's id (GOV.UK's). */
    public function test_a_summary_reaches_a_refused_radio_groups_first_radio(): void
    {
        $this->shareErrors(['method' => 'Choose how to be paid.']);

        $page = $this->render(<<<'BLADE'
            <x-error-summary />
            <x-radios name="method" legend="Payout method" :options="['paypal' => 'PayPal', 'card' => 'Card', 'crypto' => 'Crypto']" />
            BLADE);

        $this->assertSame('#method', $page->querySelector('.error-summary a')?->getAttribute('href'));
        $first = $page->getElementById('method');
        $this->assertNotNull($first);
        $this->assertSame(['radio', 'paypal'], [$first->getAttribute('type'), $first->getAttribute('value')]);
        $this->assertSame('true', $first->closest('fieldset')?->getAttribute('aria-invalid'));
        $this->assertSame(['method', 'method-2', 'method-3'], array_map(
            static fn (DomElement $radio): string => $radio->id,
            iterator_to_array($page->querySelectorAll('input[type="radio"]')),
        ));
        $this->assertSame(['method', 'method-2', 'method-3'], array_map(
            static fn (DomElement $label): string => (string)$label->getAttribute('for'),
            iterator_to_array($page->querySelectorAll('.choice label')),
        ));
    }

    /** Stored as ticked, unticked behind a hidden `0`, refused: the box comes back unticked; ticked, it comes back ticked. */
    public function test_a_checkbox_comes_back_as_the_refused_submit_left_it(): void
    {
        $blade = '<input type="hidden" name="agree" value="0"><x-field name="agree" type="checkbox" value="1" label="Agree" :checked="$stored" />';

        $this->flashOldInput(['title' => 'Posted', 'agree' => '0']);
        $this->assertFalse($this->render($blade, ['stored' => true])->getElementById('agree')?->hasAttribute('checked'));

        $this->flashOldInput(['title' => 'Posted', 'agree' => '1']);
        $this->assertTrue($this->render($blade, ['stored' => false])->getElementById('agree')?->hasAttribute('checked'));
    }

    /** A caller's attribute comes escaped from the Blade tag: it is printed once escaped, never twice. */
    public function test_a_callers_attributes_are_escaped_once(): void
    {
        $page = $this->render('<x-field name="q" label="Search" placeholder="{{ $words }}" :value="$words" />', ['words' => 'Tom & "Jerry"']);
        $control = $page->getElementById('q');

        $this->assertSame(['Tom & "Jerry"', 'Tom & "Jerry"'], [$control?->getAttribute('placeholder'), $control?->getAttribute('value')]);
    }

    public function test_a_select_draws_its_options_with_the_chosen_one(): void
    {
        $this->flashOldInput(['conditions' => ['status' => '2']]);

        $page = $this->render('<x-field name="conditions.status" label="Status" type="select" blank="All" :options="[1 => \'Pending\', 2 => \'Approved\']" />');

        $this->assertSame('conditions[status]', $page->getElementById('conditions-status')?->getAttribute('name'));
        $this->assertSame(['', '1', '2'], array_map(
            static fn (DomElement $option): string => (string)$option->getAttribute('value'),
            iterator_to_array($page->querySelectorAll('option')),
        ));
        $this->assertSame('Approved', $page->querySelector('option[selected]')?->textContent);
    }

    /**
     * The id of each summary link's target, in the summary's order, failing on a link that reaches no refused control.
     *
     * @return list<string>
     */
    private function linkedControls(HTMLDocument $page): array
    {
        $links = iterator_to_array($page->querySelectorAll('.error-summary a'));
        $this->assertCount(count($page->querySelectorAll('[aria-invalid="true"]')), $links, 'One link per refused control.');

        return array_values(array_map(function (DomElement $link) use ($page): string {
            $control = $page->getElementById(substr((string)$link->getAttribute('href'), 1));
            $this->assertSame('true', $control?->getAttribute('aria-invalid'), "{$link->getAttribute('href')} reaches no refused control.");

            return $control->id;
        }, $links));
    }

    /** @param  array<string, mixed>  $data */
    private function render(string $blade, array $data = []): HTMLDocument
    {
        return $this->document(Blade::render($blade, $data));
    }
}
