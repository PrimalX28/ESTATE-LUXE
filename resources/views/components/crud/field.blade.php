@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'placeholder' => null,
    'isRequired' => false,
    'hint' => null,
    'rows' => 4,
    'accessibleErrors' => false,
])

@php
    $hasError = $accessibleErrors && $errors->has($name);
    $errorId = $name . '-error';
    $invalidControlClasses = 'border-status-danger-border bg-status-danger-background focus:border-status-danger-foreground focus:ring-status-danger-foreground';
@endphp

<div {{ $attributes->class(['space-y-1.5']) }}>
    <label for="{{ $name }}" class="field-label">
        {{ $label }}
        @if ($isRequired)
            <span class="ml-1 text-rose-600" aria-hidden="true">*</span>
            <span class="sr-only">(required)</span>
        @endif
    </label>

    @if ($type === 'textarea')
        <textarea
            id="{{ $name }}"
            name="{{ $name }}"
            rows="{{ $rows }}"
            @class(['input-control', $invalidControlClasses => $hasError])
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            {{ $attributes->except(['class', 'required']) }}
        >{{ old($name, $value) }}</textarea>
    @else
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @class(['input-control', $invalidControlClasses => $hasError])
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif
            value="{{ old($name, $value) }}"
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            {{ $attributes->except(['class', 'required']) }}
        >
    @endif

    @if ($hint)
        <p class="text-xs text-slate-500">{{ $hint }}</p>
    @endif

    @if ($hasError)
        <x-input-error :messages="$errors->get($name)" :id="$errorId" />
    @else
        <x-input-error :messages="$errors->get($name)" />
    @endif
</div>
