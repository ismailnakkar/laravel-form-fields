<?php

declare(strict_types=1);

namespace FormFields;

use Illuminate\Contracts\Support\MessageBag;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;

/**
 * The messages a field or a summary reads: a form's own `MessageBag`, else the named bag of the shared `errors`, as
 * `ShareErrorsFromSession` (or a test's `withViewErrors()`) left it; null when nothing was shared.
 *
 * @internal
 */
final class Messages
{
    public static function of(string|MessageBag $bag): ?MessageBag
    {
        if ($bag instanceof MessageBag) {
            return $bag;
        }

        $errors = View::shared('errors');

        return $errors instanceof ViewErrorBag ? $errors->getBag($bag) : null;
    }
}
