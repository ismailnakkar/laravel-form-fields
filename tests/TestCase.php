<?php

declare(strict_types=1);

namespace FormFields\Tests;

use Dom\HTMLDocument;
use FormFields\FormFieldsServiceProvider;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Orchestra\Testbench\Attributes\WithConfig;
use Orchestra\Testbench\TestCase as Testbench;

// Blade::render() templates never change on disk, so a cached compile would hide a broken component.
#[WithConfig('view.cache', false)]
abstract class TestCase extends Testbench
{
    /** @return list<class-string> */
    protected function getPackageProviders($app): array
    {
        return [FormFieldsServiceProvider::class];
    }

    /** @param  array<string, string|list<string>>  $errors  each field's message, or its messages in order */
    protected function shareErrors(array $errors, string $bag = 'default'): void
    {
        View::share('errors', (new ViewErrorBag)->put($bag, new MessageBag($errors)));
    }

    /**
     * As a refused submit's redirect leaves it: the input flashed to the session the request reads.
     *
     * @param  array<string, mixed>  $input
     */
    protected function flashOldInput(array $input): void
    {
        $session = Session::driver();
        $this->assertInstanceOf(Store::class, $session);
        $session->flashInput($input);
        Request::setLaravelSession($session);
    }

    protected function document(string $html): HTMLDocument
    {
        return HTMLDocument::createFromString("<!DOCTYPE html><body>{$html}</body>", LIBXML_NOERROR);
    }
}
