<?php

declare(strict_types=1);

namespace FormFields\View;

use FormFields\FormFieldsServiceProvider;
use Illuminate\Support\Facades\Lang;

/**
 * The components' words, under `form-fields::messages` in the app's locale: an app rewords one in
 * `lang/vendor/form-fields/{locale}/messages.php`.
 *
 * @internal
 */
final class Wording
{
    private const string FILE = 'messages';

    /** @param  string  $key  dotted, under the file (`error.prefix`) */
    public static function of(string $key): string
    {
        $line = Lang::get(FormFieldsServiceProvider::NAMESPACE . '::' . self::FILE . ".{$key}");

        return is_string($line) ? $line : $key;
    }
}
