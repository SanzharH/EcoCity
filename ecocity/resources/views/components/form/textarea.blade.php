@props([
    'name',
    'label',
    'value' => null,
    'required' => false,
    'hint' => null,
    'id' => null,
])
@php
    $id = $id ?? 'f-'.$name;
    $hasError = $errors->has($name);
    $describedBy = trim(($hint ? $id.'-hint ' : '').($hasError ? $id.'-error' : ''));
@endphp
<div class="field">
    <label class="field__label" for="{{ $id }}">
        {{ $label }}@if ($required) <span class="required" aria-hidden="true">*</span>@endif
    </label>
    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($required) required @endif
        @if ($hasError) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge(['class' => 'textarea']) }}
    >{{ old($name, $value) }}</textarea>
    @if ($hint)
        <span class="field__hint" id="{{ $id }}-hint">{{ $hint }}</span>
    @endif
    @if ($hasError)
        <span class="field__error" id="{{ $id }}-error">{{ $errors->first($name) }}</span>
    @endif
</div>
