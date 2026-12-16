{{-- FormFields\View\Components\Label's: for the control's id, then the caller's attributes. --}}
<label for="{{ $for }}" {{ $attributes->except('for')->class(['ff-label', 'ff-visually-hidden' => $hidden]) }}>{{ $slot }}</label>
