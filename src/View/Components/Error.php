<?php

declare(strict_types=1);

namespace FormFields\View\Components;

use FormFields\Control;
use FormFields\FieldError;
use FormFields\View\Target;
use FormFields\View\Wording;
use Illuminate\Contracts\Support\MessageBag;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use InvalidArgumentException;

/**
 * `<x-form-fields::error>`: a field's error line alone, `<p id="{id}-error" class="ff-error">` after a visually hidden
 * "Error:", nothing when the field was not refused. For a widget no `Control` builds (a captcha's frame); the
 * package's fields draw their own, and a refusal with no field on the page is a notice (`<x-form-fields::refusal>`).
 * It never takes `role="alert"`: the refused control names it in `aria-describedby`, so a screen reader reads it there.
 */
final class Error extends Component
{
    /** @var view-string */
    private const string VIEW = 'form-fields::components.error';

    public readonly FieldError $error;

    /**
     * @param  string|null  $name  the field's name or key, as its control takes it; null when `$error` is given
     * @param  string|null  $id  the control's id, when it was given one
     * @param  string|MessageBag  $bag  a named error bag, or a form's own messages
     * @param  string|null  $key  the key its error is filed under where the name does not give it, as its control's
     * @param  Control|null  $control  the control it speaks for, in place of `$name`
     * @param  FieldError|null  $error  an error already read, or one made directly, in place of `$name`
     *
     * @throws InvalidArgumentException when given no name, control or error
     */
    public function __construct(
        ?string $name = null,
        ?string $id = null,
        string|MessageBag $bag = FieldError::DEFAULT_BAG,
        ?FieldError $error = null,
        ?string $key = null,
        ?Control $control = null,
    ) {
        $this->error = Target::errorOf($name, $id, $bag, $key, $control, $error);
    }

    public function shouldRender(): bool
    {
        return $this->error->refused();
    }

    public function render(): View
    {
        return $this->factory()->make(self::VIEW, ['errorPrefix' => Wording::of('error.prefix')]);
    }
}
