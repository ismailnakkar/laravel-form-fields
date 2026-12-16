<?php

declare(strict_types=1);

namespace FormFields\Tests;

use FormFields\ControlType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ControlTypeTest extends TestCase
{
    /** HTML's `readonly` applies to text-like inputs, number, the date and time inputs and a textarea; nothing else. */
    private const array TAKES_READ_ONLY = [
        'button'         => false,
        'checkbox'       => false,
        'color'          => false,
        'date'           => true,
        'datetime-local' => true,
        'email'          => true,
        'file'           => false,
        'hidden'         => false,
        'image'          => false,
        'month'          => true,
        'number'         => true,
        'password'       => true,
        'radio'          => false,
        'range'          => false,
        'reset'          => false,
        'search'         => true,
        'submit'         => false,
        'tel'            => true,
        'text'           => true,
        'time'           => true,
        'url'            => true,
        'week'           => true,
        'select'         => false,
        'textarea'       => true,
    ];

    /** @return iterable<string, array{string, bool}> */
    public static function readOnlyCases(): iterable
    {
        foreach (self::TAKES_READ_ONLY as $type => $takes) {
            yield $type => [$type, $takes];
        }
    }

    #[DataProvider('readOnlyCases')]
    public function test_which_types_take_read_only(string $type, bool $takes): void
    {
        $this->assertSame($takes, ControlType::from($type)->takesReadOnly());
    }

    public function test_every_type_is_listed(): void
    {
        $this->assertSame(
            array_keys(self::TAKES_READ_ONLY),
            array_map(static fn (ControlType $type): string => $type->value, ControlType::cases()),
        );
    }
}
