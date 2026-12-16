<?php

declare(strict_types=1);

namespace FormFields\View\Components;

use FormFields\View\Wording;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Illuminate\View\ComponentAttributeBag;

/**
 * `<x-form-fields::flag-filter>`: a list's filter on a yes-or-no column, an `<x-form-fields::field>` select of three
 * states: blank for any, `1` for yes, `0` for no. A filter no form refuses: it reads no error and refills no old input,
 * its value the list's query as given. The caller's attributes go on the select.
 */
final class FlagFilter extends Component
{
    /** @var view-string */
    private const string VIEW = 'form-fields::components.flag-filter';

    /** What the select posts for yes. */
    private const string YES = '1';

    /** What the select posts for no. */
    private const string NO = '0';

    /** @var array<array-key, string> the two states, yes first, by what each posts */
    public readonly array $options;

    /** The blank option's label: any, which filters nothing. */
    public readonly string $any;

    /**
     * @param  mixed  $value  the list's filter as given: `true`, `1` or `'1'` for yes, `false`, `0` or `'0'` for no, null
     *                        or `''` for any
     * @param  bool  $labelHidden  the label read by a screen reader only
     * @param  string|null  $yes  the yes option's label, else `form-fields::messages.flag-filter.yes`
     * @param  string|null  $no  the no option's label, else `form-fields::messages.flag-filter.no`
     * @param  string|null  $any  the blank option's label, else `form-fields::messages.flag-filter.any`
     * @param  array<string, mixed>|ComponentAttributeBag  $wrapper  the field's outer element's attributes, for layout only
     */
    public function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly mixed $value = null,
        public readonly ?string $id = null,
        public readonly bool $labelHidden = false,
        ?string $yes = null,
        ?string $no = null,
        ?string $any = null,
        public readonly array|ComponentAttributeBag $wrapper = [],
    ) {
        $this->options = [
            self::YES => $yes ?? Wording::of('flag-filter.yes'),
            self::NO  => $no ?? Wording::of('flag-filter.no'),
        ];
        $this->any = $any ?? Wording::of('flag-filter.any');
    }

    public function render(): View
    {
        return $this->factory()->make(self::VIEW);
    }
}
