@props(['name', 'label', 'type' => 'text', 'placeholder', 'autocomplete', 'value' => null, 'required' => true])
<div class="field">
    <label for="{{ $name }}">{{ $label }}</label>
    <div class="control">
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}"
            placeholder="{{ $placeholder }}" @required($required) {{ $attributes }}
            @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
            @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
        @if ($type === 'password')
            <button type="button" class="reveal" aria-controls="{{ $name }}" aria-label="Show {{ strtolower($label) }}" hidden>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <path d="M2 12Q12 -4 22 12Q12 28 2 12Z"/><circle cx="12" cy="12" r="3"/>
                    <path class="slash" d="M3 3L21 21"/>
                </svg>
            </button>
        @endif
    </div>
    @error($name)<p class="error" role="alert" id="{{ $name }}-error">{{ $message }}</p>@enderror
</div>
