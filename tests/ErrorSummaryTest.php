<?php

declare(strict_types=1);

namespace FormFields\Tests;

use FormFields\ErrorSummary;
use FormFields\SummaryEntry;
use Illuminate\Support\MessageBag;
use InvalidArgumentException;

final class ErrorSummaryTest extends TestCase
{
    public function test_no_shared_errors_is_an_empty_summary(): void
    {
        $this->assertSame([], ErrorSummary::of());
    }

    /** One line per refused field, in the bag's order, saying its first message, as its error line does. */
    public function test_one_entry_per_field_in_the_bags_order(): void
    {
        $this->shareErrors(['email' => ['Enter your email.', 'Enter a valid email.'], 'rates.US' => 'The rate must be a number.']);

        $this->assertEquals(
            [new SummaryEntry('email', 'email', 'Enter your email.'), new SummaryEntry('rates.US', 'rates-US', 'The rate must be a number.')],
            ErrorSummary::of(),
        );
        $this->assertSame(['#email', '#rates-US'], self::hrefs(ErrorSummary::of()));
    }

    /** A named bag's ids start with its name, as its controls' do; the shared default bag is not read. */
    public function test_a_named_bag_names_the_ids(): void
    {
        $this->shareErrors(['email' => 'Taken.'], 'invite');

        $this->assertEquals([new SummaryEntry('email', 'invite-email', 'Taken.')], ErrorSummary::of('invite'));
        $this->assertSame([], ErrorSummary::of());
    }

    public function test_a_forms_own_messages_stand_in_for_the_shared_bag(): void
    {
        $this->shareErrors(['name' => 'Another form\'s refusal.']);

        $this->assertEquals([new SummaryEntry('name', 'name', 'Too long.')], ErrorSummary::of(new MessageBag(['name' => 'Too long.'])));
        $this->assertSame([], ErrorSummary::of(new MessageBag));
    }

    /** A key filed with no message (a form's own bag given an empty list) is no refusal, as its control's line says. */
    public function test_a_key_with_no_message_is_not_listed(): void
    {
        $this->assertSame(['#title'], self::hrefs(ErrorSummary::of(new MessageBag(['tags' => [], 'title' => 'Too long.']))));
    }

    /** One control per row (`urls[1]`, or `urls[]` with its row's key): each row's error links its own row. */
    public function test_an_item_is_its_own_field_by_default(): void
    {
        $this->shareErrors(['urls.1' => 'Link 2 is not valid.', 'urls.3' => 'Link 4 is not valid.']);

        $this->assertSame(['#urls-1', '#urls-3'], self::hrefs(ErrorSummary::of()));
    }

    /** A control given its own id, or a widget the package builds no control for (a captcha), names it by name or key. */
    public function test_a_field_given_its_own_id(): void
    {
        $this->shareErrors(['email' => 'Enter your email.', 'rates.US' => 'Not a number.', 'cf-turnstile-response' => 'Confirm you are human.']);

        $this->assertSame(
            ['#sign-in-email', '#us-rate', '#captcha'],
            self::hrefs(ErrorSummary::of(ids: ['email' => 'sign-in-email', 'rates[US]' => 'us-rate', 'cf-turnstile-response' => 'captcha'])),
        );
    }

    /** A list drawn as one control (`tags[]`) says one line for its items, its own error first, as its line does. */
    public function test_a_list_drawn_as_one_control_takes_its_items(): void
    {
        $this->shareErrors(['tags.2' => 'Tag 3 is too long.', 'title' => 'Too long.', 'tags.1' => 'Tag 2 is too long.']);

        $this->assertEquals(
            [new SummaryEntry('tags', 'tags', 'Tag 3 is too long.'), new SummaryEntry('title', 'title', 'Too long.')],
            ErrorSummary::of(ids: ['tags[]' => 'tags']),
        );

        $this->shareErrors(['tags.2' => 'Tag 3 is too long.', 'tags' => 'At most five tags.']);
        $this->assertEquals([new SummaryEntry('tags', 'tags', 'At most five tags.')], ErrorSummary::of(ids: ['tags[]' => 'tags']));
    }

    /** An item goes to the nearest field named: its own when named, else the list's. */
    public function test_an_item_goes_to_the_nearest_field_named(): void
    {
        $this->shareErrors(['rates.US' => 'Not a number.', 'rates.FR' => 'Too high.']);

        $this->assertSame(['#us-rate', '#rates'], self::hrefs(ErrorSummary::of(ids: ['rates' => 'rates', 'rates.US' => 'us-rate'])));
    }

    /** Two forms sharing the default bag: each summary lists only its own fields, a list named taking its items. */
    public function test_only_lists_the_fields_named(): void
    {
        $this->shareErrors(['email' => 'Enter your email.', 'tags.1' => 'Tag 2 is too long.', 'rates.US' => 'Not a number.', 'password' => 'Enter a password.']);

        $this->assertSame(['#email', '#tags-1', '#rates-US'], self::hrefs(ErrorSummary::of(only: ['email', 'tags[]', 'rates[US]'])));
        $this->assertSame(['#rates-US'], self::hrefs(ErrorSummary::of(only: ['rates'])));
        $this->assertSame(['#tags'], self::hrefs(ErrorSummary::of(ids: ['tags[]' => 'tags'], only: ['tags'])));
        $this->assertSame([], ErrorSummary::of(only: []));
    }

    public function test_except_leaves_out_the_fields_named(): void
    {
        $this->shareErrors(['email' => 'Enter your email.', 'tags.1' => 'Tag 2 is too long.', 'rates.US' => 'Not a number.', 'password' => 'Enter a password.']);

        $this->assertSame(['#tags-1', '#password'], self::hrefs(ErrorSummary::of(except: ['email', 'rates'])));
        $this->assertSame(['#email', '#rates-US', '#password'], self::hrefs(ErrorSummary::of(except: ['tags.1'])));
        $this->assertCount(4, ErrorSummary::of(except: []));
    }

    /** A list drawn as one control is one form's: any of it named keeps or leaves out its line whole, never in part. */
    public function test_a_list_drawn_as_one_control_goes_whole(): void
    {
        $this->shareErrors(['tags.0' => 'Tag 1 is too long.', 'tags.1' => 'Tag 2 is too long.', 'email' => 'Enter your email.']);

        $this->assertSame(['#email'], self::hrefs(ErrorSummary::of(ids: ['tags[]' => 'tags'], except: ['tags.0'])));
        $this->assertSame(['#tags'], self::hrefs(ErrorSummary::of(ids: ['tags[]' => 'tags'], only: ['tags[1]'])));
        $this->assertSame(['#tags-1', '#email'], self::hrefs(ErrorSummary::of(except: ['tags.0'])));
    }

    public function test_only_and_except_are_never_given_together(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('An error summary takes `only` or `except`, not both.');

        ErrorSummary::of(only: ['email'], except: ['password']);
    }

    /**
     * @param  list<SummaryEntry>  $entries
     * @return list<string>
     */
    private static function hrefs(array $entries): array
    {
        return array_map(static fn (SummaryEntry $entry): string => $entry->href, $entries);
    }
}
