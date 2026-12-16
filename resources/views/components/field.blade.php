{{-- FormFields\View\Components\Field's: GOV.UK's order, the label, the hint, the error line, then the control, which
     names the hint and the line in its aria-describedby. The markup and its classes are the package's promise. --}}
@use('FormFields\Element')
<div {{ $wrapperAttributes }}>
    <label for="{{ $field->id }}" @class(['ff-label', 'ff-visually-hidden' => $labelHidden])>{{ $label }}</label>
    @if ($hinted)
        <div id="{{ $field->error->hintId() }}" {{ $hint->attributes->except('id')->class('ff-hint') }}>{{ $hint }}</div>
    @endif
    <x-form-fields::error :error="$field->error" />
    @if ($prefixed || $suffixed)
        <div class="ff-input__wrapper">
    @endif
    @if ($prefixed)
            <div class="ff-input__prefix" aria-hidden="true">{{ $prefix }}</div>
    @endif
    @if ($field->type->element() === Element::select)
        <select {{ $controlAttributes }}>
            @if ($slot->hasActualContent())
                {{ $slot }}
            @else
                @foreach ($field->options as $option)
                    <option value="{{ $option->value }}"{{ $option->selected ? ' selected' : '' }}>{{ $option->label }}</option>
                @endforeach
            @endif
        </select>
    @elseif ($field->type->element() === Element::textarea)
        <textarea {{ $controlAttributes }}>{{ $field->value }}</textarea>
    @else
        <input {{ $controlAttributes }}>
    @endif
    @if ($suffixed)
            <div class="ff-input__suffix" aria-hidden="true">{{ $suffix }}</div>
    @endif
    @if ($prefixed || $suffixed)
        </div>
    @endif
</div>
