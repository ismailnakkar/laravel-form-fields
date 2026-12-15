@use('FormFields\Control')
@use('FormFields\FieldError')
@props(['name', 'legend', 'options', 'value' => null])
@php($group = FieldError::of($name))
<fieldset {{ $group->radioGroupAttributes($attributes, isset($hint)) }}>
    <legend>{{ $legend }}</legend>
    @isset($hint)
        <p id="{{ $group->hintId() }}" class="field-hint">{{ $hint }}</p>
    @endisset
    @if ($group->refused())
        <p {{ $group->lineAttributes() }} class="field-error"><span class="visually-hidden">{{ __('Error:') }}</span> {{ $group->message }}</p>
    @endif
    @foreach ($options as $option => $label)
        @php($radio = Control::of($name, position: $loop->iteration, type: 'radio', value: $option, checked: (string)$option === (string)$value))
        <div class="choice">
            <input {{ $radio->attributes() }}>
            <label for="{{ $radio->id }}">{{ $label }}</label>
        </div>
    @endforeach
</fieldset>
