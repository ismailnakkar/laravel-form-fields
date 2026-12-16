<?php

declare(strict_types=1);

namespace FormFields\View\Components;

use BackedEnum;
use Closure;
use FormFields\Control;
use FormFields\ControlType;
use FormFields\FieldError;
use FormFields\TextValue;
use FormFields\View\Choice;
use FormFields\View\Slot;
use FormFields\View\Wrapper;
use Illuminate\Contracts\Support\MessageBag;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Illuminate\View\ComponentAttributeBag;
use InvalidArgumentException;
use LogicException;
use Stringable;

/**
 * `<x-form-fields::radios>`: a radio group, GOV.UK's: a `<fieldset>` marked by its error
 * (`FieldError::radioGroupAttributes()`), its legend, hint and error line, then a radio per option, each given its
 * place: the first takes the field's id, the next `{id}-2`. Radios of the page's own layout (cards, a choice with parts)
 * go in the default slot in place of the options, each an `<x-form-fields::radio>`. The caller's attributes go on the
 * fieldset, but `required`, which goes on each radio drawn from the options.
 */
final class Radios extends Component
{
    /** @var view-string */
    private const string VIEW = 'form-fields::components.radios';

    /** HTML takes `required` on a radio, never on its fieldset. */
    private const string REQUIRED = 'required';

    /** The method a backed enum's case is labelled by. */
    private const string LABEL_METHOD = 'label';

    public readonly FieldError $error;

    /** @var list<Choice> */
    public readonly array $choices;

    /** The fieldset's layout: `ff-field ff-field--radios`, `ff-field--error` when refused, then the caller's wrapper. */
    private readonly ComponentAttributeBag $wrapperAttributes;

    /**
     * @param  string  $name  as posted, brackets or dots ({@see Control::of()})
     * @param  string|null  $legend  the legend's text; a `legend` slot in its place takes markup
     * @param  array<array-key, string|Stringable|BackedEnum>  $options  the radios: labels by value, or a backed enum's
     *                                                                   cases, each labelled by its `label()`
     * @param  mixed  $value  the radio ticked when no refused submit says otherwise, compared as text: a case as its value
     * @param  string|null  $id  the field's id, its first radio's; the key as an id when null
     * @param  bool  $readsError  false for a group no form refuses, or whose page says its error elsewhere
     * @param  bool  $refills  false where old input is another form's (one dialog per row)
     * @param  array<string, mixed>|ComponentAttributeBag  $wrapper  the fieldset's attributes for layout, as the field's
     *                                                               wrapper; the caller's own attributes join it
     *
     * @throws InvalidArgumentException for a case with no `label()`, or a wrapper's `id`, `role` or `aria-*`
     */
    public function __construct(
        string $name,
        public readonly ?string $legend = null,
        array $options = [],
        mixed $value = null,
        ?string $id = null,
        string|MessageBag $bag = FieldError::DEFAULT_BAG,
        ?string $key = null,
        bool $readsError = true,
        bool $refills = true,
        array|ComponentAttributeBag $wrapper = [],
    ) {
        $error = FieldError::of($key ?? $name, $id, $bag);
        $this->error = $readsError ? $error : new FieldError($error->key, $error->id, null);
        $chosen = TextValue::of($value);
        $choices = [];

        foreach ($options as $optionValue => $label) {
            $radioValue = $label instanceof BackedEnum ? $label : $optionValue;
            $choices[] = new Choice(
                Control::of(
                    name: $name,
                    id: $id,
                    position: count($choices) + 1,
                    type: ControlType::radio,
                    value: $radioValue,
                    checked: $chosen !== null && TextValue::of($radioValue) === $chosen,
                    bag: $bag,
                    key: $key,
                    refills: $refills,
                ),
                $label instanceof BackedEnum ? self::caseLabel($label) : (string)$label,
            );
        }

        $this->choices = $choices;
        $this->wrapperAttributes = Wrapper::attributes($wrapper, ['ff-field', 'ff-field--radios', 'ff-field--error' => $this->error->refused()]);
    }

    /**
     * The view, once the slots are known; a group given no legend, or radios both by its options and by its slot, or
     * by neither, throws a `LogicException` as it renders.
     */
    public function render(): Closure
    {
        return function (array $data): View {
            if (! Slot::given($data['legend'] ?? null)) {
                throw new LogicException("The radios [{$this->error->key}] need a legend: a `legend` prop or slot.");
            }

            $slotted = Slot::given($data['slot'] ?? null);

            if ($slotted === ($this->choices !== [])) {
                throw new LogicException("The radios [{$this->error->key}] take their radios from the options or from the slot, one of them.");
            }

            $hinted = Slot::given($data['hint'] ?? null);
            $attributes = $this->attributes;
            $required = $attributes->has(self::REQUIRED);

            return $this->factory()->make(self::VIEW, [
                'hinted'          => $hinted,
                'slotted'         => $slotted,
                'groupAttributes' => $this->error->radioGroupAttributes(
                    $attributes->except(self::REQUIRED)->merge($this->wrapperAttributes->getAttributes(), escape: false),
                    $hinted,
                ),
                'radioAttributes' => new ComponentAttributeBag(['class' => 'ff-radios__input', ...($required ? [self::REQUIRED => true] : [])]),
            ]);
        };
    }

    /** @throws InvalidArgumentException for a case with no `label()` */
    private static function caseLabel(BackedEnum $case): string
    {
        $label = method_exists($case, self::LABEL_METHOD) ? $case->{self::LABEL_METHOD}() : null;

        if (! is_string($label) && ! $label instanceof Stringable) {
            throw new InvalidArgumentException('A radio of ' . $case::class . ' needs its case labelled: a label() that returns text.');
        }

        return (string)$label;
    }
}
