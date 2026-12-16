{{-- FormFields\View\Components\Radios's: GOV.UK's radios, the fieldset marked by its error, its legend, hint and error
     line, then the radios, the first taking the field's id. --}}
<fieldset {{ $groupAttributes }}>
    <legend class="ff-legend">{{ $legend }}</legend>
    @if ($hinted)
        <div id="{{ $error->hintId() }}" {{ $hint->attributes->except('id')->class('ff-hint') }}>{{ $hint }}</div>
    @endif
    <x-form-fields::error :error="$error" />
    @if ($slotted)
        {{ $slot }}
    @else
        <div class="ff-radios">
            @foreach ($choices as $choice)
                <div class="ff-radios__item">
                    <input {{ $choice->control->attributes($radioAttributes) }}>
                    <label for="{{ $choice->control->id }}" class="ff-radios__label">{{ $choice->label }}</label>
                </div>
            @endforeach
        </div>
    @endif
</fieldset>
