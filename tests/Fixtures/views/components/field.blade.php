@use('FormFields\Element')
<div class="field">
    <label for="{{ $field->id }}">{{ $label }}</label>
    @isset($hint)
        <p id="{{ $field->error->hintId() }}" class="field-hint">{{ $hint }}</p>
    @endisset
    @if ($field->error->refused())
        <p {{ $field->error->lineAttributes() }} class="field-error"><span class="visually-hidden">{{ __('Error:') }}</span> {{ $field->error->message }}</p>
    @endif
    @if ($field->type->element() === Element::select)
        <select {{ $field->attributes($attributes, isset($hint)) }}>
            @foreach ($field->options as $option)
                <option value="{{ $option->value }}" @selected($option->selected)>{{ $option->label }}</option>
            @endforeach
        </select>
    @elseif ($field->type->element() === Element::textarea)
        <textarea {{ $field->attributes($attributes, isset($hint)) }}>{{ $field->value }}</textarea>
    @else
        <input {{ $field->attributes($attributes, isset($hint)) }}>
    @endif
</div>
