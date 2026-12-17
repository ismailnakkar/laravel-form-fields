{{-- FormFields\View\Components\ErrorSummary's: GOV.UK's error summary, a heading and a link per refused field, no live role. --}}
<div {{ $attributes->except(['data-error-summary', 'tabindex'])->class('ff-error-summary') }} data-error-summary tabindex="-1">
    <h2 class="ff-error-summary__title">{{ $heading }}</h2>
    <ul class="ff-error-summary__list">
        @foreach ($entries as $entry)
            <li><a href="{{ $entry->href }}">{{ $entry->message }}</a></li>
        @endforeach
    </ul>
</div>
