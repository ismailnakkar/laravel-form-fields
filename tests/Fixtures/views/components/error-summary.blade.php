@use('FormFields\ErrorSummary')
@use('FormFields\FieldError')
@props(['bag' => FieldError::DEFAULT_BAG, 'ids' => []])
@php($entries = ErrorSummary::of($bag, $ids))
@if ($entries !== [])
    <div class="error-summary">
        <h2>{{ __('There is a problem') }}</h2>
        <ul>
            @foreach ($entries as $entry)
                <li><a href="{{ $entry->href }}">{{ $entry->message }}</a></li>
            @endforeach
        </ul>
    </div>
@endif
