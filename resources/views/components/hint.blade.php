{{-- FormFields\View\Components\Hint's: its id the one the control names ({id}-hint), then the caller's attributes. --}}
<div id="{{ $error->hintId() }}" {{ $attributes->except('id')->class('ff-hint') }}>{{ $slot }}</div>
