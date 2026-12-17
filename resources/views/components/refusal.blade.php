{{-- FormFields\View\Components\Refusal's: one notice, focused on load as data-focus-invalid's fallback, no live role
     unless $live. One message is a paragraph, several a list; the slot follows them. --}}
<div {{ $noticeAttributes }} tabindex="-1" data-focus-invalid-fallback>
    @if ($prefix !== '')
        <span class="ff-visually-hidden">{{ $prefix }}</span>
    @endif
    @if (count($messages) === 1)
        <p class="ff-refusal__message">{{ $messages[0] }}</p>
    @else
        <ul class="ff-refusal__list">
            @foreach ($messages as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    @endif
    @if ($extra)
        <div class="ff-refusal__extra">{{ $slot }}</div>
    @endif
</div>
