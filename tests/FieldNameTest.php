<?php

declare(strict_types=1);

namespace FormFields\Tests;

use FormFields\FieldName;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FieldNameTest extends TestCase
{
    /** @return iterable<string, array{string, string, string, string}> name, key, posted, id */
    public static function names(): iterable
    {
        yield 'plain' => ['email', 'email', 'email', 'email'];
        yield 'brackets' => ['rates[US]', 'rates.US', 'rates[US]', 'rates-US'];
        yield 'nested brackets' => ['translations[fr][title]', 'translations.fr.title', 'translations[fr][title]', 'translations-fr-title'];
        yield 'dots' => ['settings.min', 'settings.min', 'settings[min]', 'settings-min'];
        yield 'deep dots' => ['settings.files.extensions', 'settings.files.extensions', 'settings[files][extensions]', 'settings-files-extensions'];
        yield 'a list' => ['urls[]', 'urls', 'urls[]', 'urls'];
        yield 'dots then brackets' => ['translations.fr[title]', 'translations.fr.title', 'translations[fr][title]', 'translations-fr-title'];
        yield 'a dotted list' => ['filters.tags[]', 'filters.tags', 'filters[tags][]', 'filters-tags'];
    }

    #[DataProvider('names')]
    public function test_a_name_given_either_way(string $name, string $key, string $posted, string $id): void
    {
        $field = FieldName::of($name);

        $this->assertSame([$key, $posted, $id], [$field->key, $field->posted, $field->id()]);
    }

    /** A list posts each control's value into one array: what a `name[]` checkbox reads its ticks from. */
    public function test_a_name_posted_as_a_list(): void
    {
        $this->assertSame([true, true, false, false], [
            FieldName::of('urls[]')->isList(),
            FieldName::of('filters.tags[]')->isList(),
            FieldName::of('rates[US]')->isList(),
            FieldName::of('email')->isList(),
        ]);
    }
}
