@props(['status', 'appointment' => false])

@php
    $value = strtolower((string) $status);

    $tone = match (true) {
        $value === 'confirmed' => 'info',
        in_array($value, ['completed', 'paid', 'approved', 'active', 'available', 'accepted', 'contacted'], true) => 'success',
        in_array($value, ['pending', 'requested', 'assigned', 'pending_confirmation', 'rescheduled', 'request_reschedule', 'draft', 'new', 'scheduled', 'in_progress', 'processing', 'reserved'], true) => 'warning',
        in_array($value, ['cancelled', 'rejected', 'failed', 'refunded', 'overdue', 'unavailable', 'no_show'], true) => 'danger',
        default => 'neutral',
    };
@endphp

<span
    {{ $attributes->class($appointment ? ['cw-badge', 'cw-appointment-status'] : ['cw-badge', "cw-badge-{$tone}"]) }}
    @if ($appointment) data-appointment-status="{{ $value }}" @endif
>
    {{ \Illuminate\Support\Str::headline($status ?: 'Unknown') }}
</span>
