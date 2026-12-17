<?php

declare(strict_types=1);

namespace FormFields\View\Components;

use Closure;
use FormFields\ErrorSummary as Summary;
use FormFields\FieldError;
use FormFields\SummaryEntry;
use FormFields\View\Slot;
use FormFields\View\Wording;
use Illuminate\Contracts\Support\MessageBag;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * `<x-form-fields::error-summary>`: a refused form's error summary, GOV.UK's: a heading, then a line per refused field, each a
 * plain link to its control ({@see Summary::of()}); nothing when nothing was refused. A `title` slot words the heading.
 * It carries no live role: the refused field a script focuses reads its own line. `data-error-summary` and `tabindex="-1"` let a script focus it.
 */
final class ErrorSummary extends Component
{
    /** @var view-string */
    private const string VIEW = 'form-fields::components.error-summary';

    /** @var list<SummaryEntry> */
    public readonly array $entries;

    /**
     * @param  string|MessageBag  $bag  the bag the form's controls take: a bag's name, or the form's own messages
     * @param  array<string, string>  $ids  the ids of controls not built with the default one, by field name or key
     *                                      ({@see Summary::of()}): a captcha's `['cf-turnstile-response' => 'captcha']`
     * @param  list<string>|null  $only  the fields to list when forms share a bag, by name or key (a list takes its items)
     * @param  list<string>|null  $except  the fields to leave out, named as in `$only`; never with it
     */
    public function __construct(
        string|MessageBag $bag = FieldError::DEFAULT_BAG,
        array $ids = [],
        ?array $only = null,
        ?array $except = null,
    ) {
        $this->entries = Summary::of($bag, $ids, $only, $except);
    }

    public function shouldRender(): bool
    {
        return $this->entries !== [];
    }

    /** The view, once the slots are known: a `title` slot words the heading, else `error-summary.title`. */
    public function render(): Closure
    {
        return fn (array $data): View => $this->factory()->make(self::VIEW, [
            'heading' => Slot::given($data['title'] ?? null) ? $data['title'] : Wording::of('error-summary.title'),
        ]);
    }
}
