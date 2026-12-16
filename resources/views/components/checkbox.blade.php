{{-- FormFields\View\Components\Checkbox's: GOV.UK's single checkbox, the error line above the box, then the hidden 0,
     the box, its label and its hint, which the box names in its aria-describedby. --}}
<div {{ $wrapperAttributes }}>
    <x-form-fields::error :error="$field->error" />
    <div class="ff-checkbox">
        @if ($untickAttributes !== null)
            <input {{ $untickAttributes }}>
        @endif
        <input {{ $controlAttributes }}>
        <label for="{{ $field->id }}" class="ff-checkbox__label">{{ $label }}</label>
        @if ($hinted)
            <div id="{{ $field->error->hintId() }}" {{ $hint->attributes->except('id')->class('ff-hint ff-checkbox__hint') }}>{{ $hint }}</div>
        @endif
    </div>
</div>
