<?php

declare(strict_types=1);

namespace FormFields\View\Components;

use FormFields\ErrorSummary;
use FormFields\FieldError;
use FormFields\SummaryEntry;
use FormFields\View\Wording;
use Illuminate\Contracts\Support\MessageBag;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * `<x-form-fields::summary>`: a refused form's error summary, GOV.UK's: a heading, then a line per refused field, each a
 * plain link to its control ({@see ErrorSummary::of()}); nothing when nothing was refused. It carries no live role:
 * the refused field a script focuses reads its own line. `data-error-summary` and `tabindex="-1"` let a script focus it.
 */
final class Summary extends Component
{
    /** @var view-string */
    private const string VIEW = 'form-fields::components.summary';

    /** @var list<SummaryEntry> */
    public readonly array $entries;

    /**
     * @param  string|MessageBag  $bag  the bag the form's controls take: a bag's name, or the form's own messages
     * @param  array<string, string>  $ids  the ids of controls not built with the default one, by field name or key
     *                                      ({@see ErrorSummary::of()}): a captcha's `['cf-turnstile-response' => 'captcha']`
     */
    public function __construct(string|MessageBag $bag = FieldError::DEFAULT_BAG, array $ids = [])
    {
        $this->entries = ErrorSummary::of($bag, $ids);
    }

    public function shouldRender(): bool
    {
        return $this->entries !== [];
    }

    public function render(): View
    {
        return $this->factory()->make(self::VIEW, ['title' => Wording::of('summary.title')]);
    }
}
