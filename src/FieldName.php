<?php

declare(strict_types=1);

namespace FormFields;

/**
 * A field's name two ways: as the form posts it (`rates[US]`, `urls[]`) and as the key Laravel files its error and old
 * input under (`rates.US`, `urls`). Given either way, brackets or dots: `settings.min` posts as `settings[min]`.
 */
final readonly class FieldName
{
    /** What ends a name posted as a list. */
    private const string LIST_SUFFIX = '[]';

    public function __construct(
        /** The dotted key: `rates.US`, a list's `urls[]` as `urls`. */
        public string $key,
        /** The name the control posts: `rates[US]`, `settings[min]`, `urls[]`. */
        public string $posted,
    ) {}

    /** @param  string  $name  brackets or dots: `rates[US]`, `settings.min`, `urls[]`, `translations.fr[title]` */
    public static function of(string $name): self
    {
        return new self(self::keyOf($name), self::postedOf($name));
    }

    /** Whether it posts as a list (`urls[]`, `filters[tags][]`): each control of the name adds its value to one array. */
    public function isList(): bool
    {
        return str_ends_with($this->posted, self::LIST_SUFFIX);
    }

    /** The key as an id: dots as dashes (`rates-US`), which a CSS selector reads without escaping. */
    public function id(): string
    {
        return str_replace('.', '-', $this->key);
    }

    private static function keyOf(string $name): string
    {
        return str_replace(['[]', '[', ']'], ['', '.', ''], $name);
    }

    /** The dots before the first bracket become brackets; the brackets after it stay as written. */
    private static function postedOf(string $name): string
    {
        $bracket = strpos($name, '[');
        $dotted = $bracket === false ? $name : substr($name, 0, $bracket);
        $rest = $bracket === false ? '' : substr($name, $bracket);
        $segments = explode('.', $dotted);
        $first = array_shift($segments);

        return $first . implode('', array_map(static fn (string $segment): string => "[{$segment}]", $segments)) . $rest;
    }
}
