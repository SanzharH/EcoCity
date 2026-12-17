{{-- Текстовое поле с подписью, подсказкой и ошибкой, связанными через aria-describedby --}}
@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'required' => false,
    'hint' => null,
    'id' => null,
])
@php
    $id = $id ?? 'f-'.str_replace(['[', ']', '.'], '-', $name);
    $errorKey = str_replace(['[', ']'], ['.', ''], $name);
    $hasError = $errors->has($errorKey);
    $describedBy = trim(($hint ? $id.'-hint ' : '').($hasError ? $id.'-error' : ''));
    $current = $type === 'password' ? null : old($errorKey, $value);
@endphp
<div class="field">
    <label class="field__label" for="{{ $id }}">
        {{ $label }}@if ($required) <span class="required" aria-hidden="true">*</span>@endif
    </label>
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($current !== null) value="{{ $current }}" @endif
        @if ($required) required @endif
        @if ($hasError) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge(['class' => 'input']) }}
    >
    @if ($hint)
        <span class="field__hint" id="{{ $id }}-hint">{{ $hint }}</span>
    @endif
    @if ($hasError)
        <span class="field__error" id="{{ $id }}-error">{{ $errors->first($errorKey) }}</span>
    @endif
</div>
