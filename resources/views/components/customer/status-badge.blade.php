@props(['status'])

@php
    $value = strtolower((string) $status);

    $tone = match (true) {
        in_array($value, ['completed', 'paid', 'approved', 'active', 'available', 'confirmed', 'accepted'], true) => 'success',
        in_array($value, ['pending', 'draft', 'new', 'scheduled', 'in_progress', 'processing', 'reserved'], true) => 'warning',
        in_array($value, ['cancelled', 'rejected', 'failed', 'refunded', 'overdue', 'unavailable'], true) => 'danger',
        default => 'neutral',
    };
@endphp

<span {{ $attributes->class(['cw-badge', "cw-badge-{$tone}"]) }}>
    {{ \Illuminate\Support\Str::headline($status ?: 'Unknown') }}
</span>
