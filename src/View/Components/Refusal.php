<?php

declare(strict_types=1);

namespace FormFields\View\Components;

use Closure;
use FormFields\FieldError;
use FormFields\Messages;
use FormFields\View\Slot;
use FormFields\View\Wording;
use FormFields\View\Wrapper;
use Illuminate\Contracts\Support\MessageBag;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Illuminate\View\ComponentAttributeBag;
use InvalidArgumentException;
use Stringable;

/**
 * `<x-form-fields::refusal>`: the notice for a refusal no field on the page can mark, so no error line says it and no
 * error summary links it: an expired link's, a captcha's whose widget is on another page, a hidden input's, an action
 * with no fields. Its messages are read from the bag by `name` or `keys` (each as its error line would say it), every
 * refusal of the bag when given neither, or given as a `message`; nothing when none was refused.
 *
 * One element, `ff-refusal`, which `@ismailnakkar/ui-behaviours`' `data-focus-invalid` focuses as the page loads when no
 * summary or refused field takes the focus (`data-focus-invalid-fallback`, `tabindex="-1"`), so a screen reader hears
 * it. It takes no live role: `live` adds `role="alert"` for a notice that arrives without a page load.
 */
final class Refusal extends Component
{
    /** @var view-string */
    private const string VIEW = 'form-fields::components.refusal';

    /** The attributes the notice keeps as the package's, whatever the caller passes. */
    private const array OWN = ['tabindex', 'data-focus-invalid-fallback'];

    /** What a caller may not set: the notice's role is the package's, by `live`. */
    private const string ROLE = 'role';

    /** A live notice's role: said at once, as it arrives. */
    private const string LIVE_ROLE = 'alert';

    /** @var list<string> what was refused, in order, each once */
    public readonly array $messages;

    /** The notice's attributes for layout: `ff-refusal`, then the wrapper's. */
    private readonly ComponentAttributeBag $wrapperAttributes;

    /**
     * @param  string|null  $name  the one field whose refusal it says, by name or key, brackets or dots
     * @param  list<string>|null  $keys  the fields whose refusals it says, in this order; every key of the bag, in its
     *                                   order, when given neither this nor `$name`
     * @param  string|MessageBag  $bag  a named error bag, or a form's own messages
     * @param  string|Stringable|null  $message  a refusal given as is, read from no bag; null for none
     * @param  bool  $live  `role="alert"`, for a notice that arrives without a page load (a script inserts it)
     * @param  bool  $prefixed  the visually hidden `refusal.prefix` ("Error:") before the messages
     * @param  array<string, mixed>|ComponentAttributeBag  $wrapper  the notice's attributes for layout, as the other
     *                                                               components' wrappers: classes joined after the
     *                                                               package's; an `id`, `role` or `aria-*` throws
     *
     * @throws InvalidArgumentException for more than one of `name`, `keys` and `message`, or a wrapper's `id`, `role`
     *                                  or `aria-*`
     */
    public function __construct(
        ?string $name = null,
        ?array $keys = null,
        string|MessageBag $bag = FieldError::DEFAULT_BAG,
        string|Stringable|null $message = null,
        public readonly bool $live = false,
        public readonly bool $prefixed = true,
        array|ComponentAttributeBag $wrapper = [],
    ) {
        if (count(array_filter([$name, $keys, $message], static fn (mixed $given): bool => $given !== null)) > 1) {
            throw new InvalidArgumentException('A refusal takes one of `name`, `keys` and `message`.');
        }

        $this->messages = $message !== null
            ? self::distinct([(string)$message])
            : self::read($name !== null ? [$name] : $keys, $bag);
        $this->wrapperAttributes = Wrapper::attributes($wrapper, ['ff-refusal']);
    }

    public function shouldRender(): bool
    {
        return $this->messages !== [];
    }

    /** The view, once the slot is known; a caller's `role` throws an `InvalidArgumentException` as it renders. */
    public function render(): Closure
    {
        return function (array $data): View {
            $attributes = $this->attributes;

            if ($attributes->has(self::ROLE)) {
                throw new InvalidArgumentException('A refusal takes no role: it has none, or `role="alert"` by `live`.');
            }

            return $this->factory()->make(self::VIEW, [
                'noticeAttributes' => new ComponentAttributeBag([
                    ...$attributes->except(self::OWN)->merge($this->wrapperAttributes->getAttributes(), escape: false)->getAttributes(),
                    ...($this->live ? [self::ROLE => self::LIVE_ROLE] : []),
                ]),
                'prefix' => $this->prefixed ? Wording::of('refusal.prefix') : '',
                'extra'  => Slot::given($data['slot'] ?? null),
            ]);
        };
    }

    /**
     * Each field's refusal as its error line says it ({@see FieldError::of()}), in the order given, or every key's of
     * the bag in its order when given none.
     *
     * @param  list<string>|null  $keys
     * @return list<string>
     */
    private static function read(?array $keys, string|MessageBag $bag): array
    {
        if ($keys === null) {
            /** @var list<array-key> $keys a bag's keys, in the order their messages were added */
            $keys = Messages::of($bag)?->keys() ?? [];
        }

        $messages = [];

        foreach ($keys as $key) {
            $messages[] = FieldError::of((string)$key, bag: $bag)->message;
        }

        return self::distinct($messages);
    }

    /**
     * @param  list<string|null>  $messages
     * @return list<string> each said once, an empty one dropped
     */
    private static function distinct(array $messages): array
    {
        return array_values(array_unique(array_filter($messages, static fn (?string $message): bool => $message !== null && trim($message) !== '')));
    }
}
