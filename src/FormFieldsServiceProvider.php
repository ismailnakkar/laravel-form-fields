<?php

declare(strict_types=1);

namespace FormFields;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

/**
 * The components under `form-fields` (`<x-form-fields::field>`), their views and their words. Nothing is published:
 * an app styles the components' classes and rewords a key in `lang/vendor/form-fields`, never copying the markup.
 *
 * @internal
 */
final class FormFieldsServiceProvider extends ServiceProvider
{
    /** The prefix of the components' tags, their views and their translation keys. */
    public const string NAMESPACE = 'form-fields';

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', self::NAMESPACE);
        $this->loadTranslationsFrom(__DIR__ . '/../lang', self::NAMESPACE);
        Blade::componentNamespace('FormFields\\View\\Components', self::NAMESPACE);
    }
}
