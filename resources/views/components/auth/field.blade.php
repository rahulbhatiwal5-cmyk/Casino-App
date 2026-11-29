@props([
    'icon',
    'name',
    'placeholder',
    'type' => 'text',
    'autocomplete' => null,
    'value' => null,
])

@php
    $isPassword = $type === 'password';
    $hasError = $errors->has($name);
@endphp

<div class="field-group">
    <label for="{{ $name }}" class="sr-only">{{ $placeholder }}</label>
    <div @class(['field', 'has-error' => $hasError])>
        <span class="field-icon"><x-auth.icon :name="$icon" /></span>

        {{ $prefix ?? '' }}

        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="{{ $type }}"
            placeholder="{{ $placeholder }}"
            @unless ($isPassword) value="{{ old($name, $value) }}" @endunless
            @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
            {{ $attributes }}
        >

        @if ($isPassword)
            <button type="button" class="field-toggle" data-password-toggle="{{ $name }}" aria-label="Show password" aria-pressed="false">
                <x-auth.icon name="eye-off" class="icon icon-hidden" />
                <x-auth.icon name="eye" class="icon icon-shown" />
            </button>
        @endif
    </div>

    @error($name)
        <p class="field-error" id="{{ $name }}-error">{{ $message }}</p>
    @enderror
</div>
