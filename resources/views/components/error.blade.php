{{-- FormFields\View\Components\Error's: the line, its id FieldError's ({id}-error), then the caller's attributes. --}}
<p {{ $error->lineAttributes($attributes->class('ff-error')) }}><span class="ff-visually-hidden">{{ $errorPrefix }}</span> {{ $error->message }}</p>
