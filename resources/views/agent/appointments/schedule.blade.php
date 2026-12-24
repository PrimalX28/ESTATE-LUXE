@extends('layouts.app')

@section('title', 'My Schedule')
@section('description', 'View your appointments and availability for the next seven days.')

@push('head')
    <style>
        .agent-schedule .schedule-summary-card {
            min-height: 112px;
            border: 1px solid #35465c;
            border-radius: .85rem;
            background: linear-gradient(145deg, #1b2a40, #142136);
            box-shadow: 0 8px 20px rgba(2, 6, 23, .12);
            transition: filter .18s ease, transform .18s ease;
        }
        .agent-schedule .schedule-summary-card:hover {
            filter: brightness(1.08);
            transform: translateY(-1px);
        }
        .agent-schedule .schedule-summary-card[data-summary="total-appointments"] { border-color: #8c7545; background: linear-gradient(145deg, #393323, #222638); }
        .agent-schedule .schedule-summary-card[data-summary="confirmed-appointments"],
        .agent-schedule .schedule-summary-card[data-summary="available-time-slots"] { border-color: #287363; background: linear-gradient(145deg, #16463f, #172c3a); }
        .agent-schedule .schedule-summary-card[data-summary="booked-time-slots"] { border-color: #765f36; background: linear-gradient(145deg, #322d24, #222638); }
        .agent-schedule .schedule-summary-label,
        .agent-schedule .schedule-summary-detail { color: #c3cfdd; }
        .agent-schedule .schedule-summary-value { color: #fff; }
        .agent-schedule .schedule-summary-icon {
            display: grid;
            width: 2rem;
            height: 2rem;
            flex: 0 0 auto;
            place-items: center;
            border: 1px solid currentColor;
            border-radius: .65rem;
            background: rgba(255, 255, 255, .08);
            color: #f4c95d;
        }
        .agent-schedule .schedule-summary-card[data-summary="confirmed-appointments"] .schedule-summary-icon,
        .agent-schedule .schedule-summary-card[data-summary="available-time-slots"] .schedule-summary-icon { color: #55d6a6; }
        .agent-schedule .schedule-summary-card[data-summary="booked-time-slots"] .schedule-summary-icon { color: #f3bd70; }
        .agent-schedule .schedule-summary-icon svg { width: 1rem; height: 1rem; }
        .agent-schedule .schedule-date-button {
            min-height: 4.25rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
        }
        .agent-schedule .schedule-date-button.is-selected {
            border-color: #c6a15b;
            background: linear-gradient(145deg, #1b2a40, #142136);
            color: #fff;
            box-shadow: 0 5px 14px rgba(15, 23, 42, .16), inset 3px 0 #c6a15b;
        }
        .agent-schedule .schedule-date-button.is-selected .schedule-date-count { color: #d4dcea; }
        .agent-schedule .schedule-date-button:focus-visible {
            outline: 2px solid #c6a15b;
            outline-offset: 2px;
        }
        .agent-schedule .schedule-date-today {
            border-color: #e8d9b6;
            background: #fbf8ef;
            color: #8a6b2f;
        }
        .agent-schedule .schedule-date-button.is-selected .schedule-date-today {
            border-color: #c6a15b;
            background: rgba(198, 161, 91, .16);
            color: #f4d797;
        }
        @media (max-width: 640px) {
            .agent-schedule .schedule-summary-card { min-height: 104px; }
        }
    </style>
@endpush

@section('content')
    <div
        class="agent-schedule space-y-6 text-[#0F172A]"
        data-testid="agent-schedule"
        x-data="{ selectedDate: '{{ $schedule['days'][0]['date']->toDateString() }}' }"
    >
        <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight">My Schedule</h2>
                <p class="mt-1 text-sm text-slate-500">Your appointments and availability for the rolling 7-day booking window.</p>
                <p class="mt-1 text-xs text-slate-500">Working days: Monday–Saturday · {{ $schedule['business_hours'] }} · Sundays excluded</p>
            </div>
            <div class="inline-flex w-fit items-center gap-2 rounded-lg border border-[#E2E8F0] bg-white px-3.5 py-2.5 text-sm font-semibold text-[#0F172A] shadow-sm">
                <x-icon name="calendar-days" class="h-4 w-4 text-[#9A7B3D]" />
                <span>
                    {{ $schedule['window_start']->format('M j, Y') }}
                    <span class="px-1 text-slate-400">–</span>
                    {{ $schedule['window_end']->format('M j, Y') }}
                </span>
            </div>
        </header>

        <section aria-label="Schedule summary" class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                ['key' => 'total-appointments', 'label' => 'Total Appointments', 'value' => $schedule['summary']['total_appointments'], 'detail' => 'In this 7-day window', 'icon' => 'calendar-check', 'tone' => 'text-[#9A7B3D] bg-[#F7F3E8]'],
                ['key' => 'confirmed-appointments', 'label' => 'Confirmed Appointments', 'value' => $schedule['summary']['confirmed_appointments'], 'detail' => 'Ready to proceed', 'icon' => 'check-circle', 'tone' => 'text-emerald-700 bg-emerald-50'],
                ['key' => 'booked-time-slots', 'label' => 'Booked Time Slots', 'value' => $schedule['summary']['booked_time_slots'], 'detail' => 'Occupied by appointments', 'icon' => 'clock-3', 'tone' => 'text-orange-700 bg-orange-50'],
                ['key' => 'available-time-slots', 'label' => 'Available Time Slots', 'value' => $schedule['summary']['available_time_slots'], 'detail' => 'Future open slots', 'icon' => 'calendar-days', 'tone' => 'text-emerald-700 bg-emerald-50'],
            ] as $metric)
                <article
                    class="schedule-summary-card p-4"
                    data-testid="schedule-summary-card"
                    data-summary="{{ $metric['key'] }}"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="schedule-summary-label text-xs font-semibold">{{ $metric['label'] }}</p>
                            <p class="schedule-summary-value mt-2 text-2xl font-bold tabular-nums" data-summary-value>{{ number_format($metric['value']) }}</p>
                            <p class="schedule-summary-detail mt-1 text-[11px]">{{ $metric['detail'] }}</p>
                        </div>
                        <span class="schedule-summary-icon">
                            <x-icon :name="$metric['icon']" class="h-5 w-5" />
                        </span>
                    </div>
                </article>
            @endforeach
        </section>

        <nav aria-label="Schedule dates" class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ($schedule['days'] as $day)
                @php
                    $dateKey = $day['date']->toDateString();
                    $isToday = $day['date']->isToday();
                @endphp
                <button
                    type="button"
                    aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                    @click="selectedDate = '{{ $dateKey }}'"
                    :aria-pressed="selectedDate === '{{ $dateKey }}' ? 'true' : 'false'"
                    :class="selectedDate === '{{ $dateKey }}' ? 'is-selected' : ''"
                    class="schedule-date-button flex min-h-14 items-center justify-between gap-2 rounded-lg border border-[#E2E8F0] bg-white px-3 py-2 text-left text-slate-600 transition-all hover:border-[#C6A15B]/60 hover:bg-[#FBF8EF]/60"
                    data-testid="schedule-date-button"
                    data-date="{{ $dateKey }}"
                >
                    <span class="min-w-0">
                        <span class="block text-xs font-bold">{{ $day['date']->format('l') }}</span>
                        <span class="mt-0.5 block text-[11px]">{{ $day['date']->format('F j') }}</span>
                    </span>
                    <span class="flex shrink-0 flex-col items-end gap-1">
                        @if ($isToday)
                            <span class="schedule-date-today rounded-full border px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide">Today</span>
                        @endif
                        <span class="schedule-date-count text-[10px] font-medium text-slate-500">{{ $day['appointments']->count() }} {{ \Illuminate\Support\Str::plural('appt', $day['appointments']->count()) }}</span>
                    </span>
                </button>
            @endforeach
        </nav>

        <section aria-label="Schedule legend" class="rounded-xl border border-[#E2E8F0] border-l-4 border-l-[#C6A15B] bg-gradient-to-r from-[#F8F9FA] to-white p-4 shadow-sm">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-3">
                <span class="mr-1 text-xs font-bold uppercase tracking-wide text-[#0F172A]">Time slot status</span>
                <span class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-sm font-semibold text-emerald-800">
                    <span class="h-2.5 w-2.5 rounded-full bg-emerald-500 ring-2 ring-emerald-200"></span>
                    Available
                </span>
                <span class="inline-flex items-center gap-2 rounded-full border border-[#E8D9B6] bg-[#FBF8EF] px-3 py-1.5 text-sm font-semibold text-[#8A6B2F]">
                    <span class="h-2.5 w-2.5 rounded-full bg-[#C6A15B] ring-2 ring-[#E8D9B6]"></span>
                    Booked
                </span>
                <span class="inline-flex items-center gap-2 rounded-full border border-slate-300 bg-slate-100 px-3 py-1.5 text-sm font-semibold text-slate-700">
                    <span class="h-2.5 w-2.5 rounded-full bg-slate-400 ring-2 ring-slate-200"></span>
                    Unavailable
                </span>
            </div>
        </section>

        <div class="space-y-5">
            @foreach ($schedule['days'] as $day)
                @php
                    $isToday = $day['date']->isToday();
                @endphp
                <section
                    @class([
                        'overflow-hidden rounded-xl border bg-white shadow-sm',
                        'border-[#C6A15B] ring-1 ring-[#C6A15B]/30' => $isToday,
                        'border-[#E2E8F0]' => ! $isToday,
                    ])
                    data-testid="schedule-day"
                    data-is-today="{{ $isToday ? 'true' : 'false' }}"
                    x-cloak
                    x-show="selectedDate === '{{ $day['date']->toDateString() }}'"
                    aria-live="polite"
                >
                    <header @class([
                        'flex flex-col gap-1 border-b border-[#E2E8F0] px-5 py-4 sm:flex-row sm:items-center sm:justify-between',
                        'bg-[#FBF8EF]' => $isToday,
                        'bg-[#F8F9FA]' => ! $isToday,
                    ])>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-bold">{{ $day['date']->format('l, F j') }}</h3>
                                @if ($isToday)
                                    <span class="rounded-full border border-[#E8D9B6] bg-white px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-[#8A6B2F]">Today</span>
                                @endif
                            </div>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $day['appointments']->count() }} {{ \Illuminate\Support\Str::plural('appointment', $day['appointments']->count()) }}</p>
                        </div>
                        <span class="text-xs font-medium text-slate-500">{{ $schedule['business_hours'] }}</span>
                    </header>

                    <div class="grid grid-cols-2 gap-2 p-4 sm:grid-cols-4 lg:grid-cols-8">
                        @foreach ($day['slots'] as $timeSlot)
                            @php
                                $slotClasses = match ($timeSlot['status']) {
                                    'available' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
                                    'booked' => 'border-[#E8D9B6] bg-[#FBF8EF] text-[#725A2B]',
                                    default => 'border-slate-200 bg-slate-100 text-slate-500',
                                };
                            @endphp
                            <div
                                class="min-h-20 rounded-lg border px-2.5 py-2 {{ $slotClasses }}"
                                data-slot-status="{{ $timeSlot['status'] }}"
                            >
                                <p class="text-xs font-bold tabular-nums">
                                    {{ $timeSlot['start']->format('g:i A') }}
                                    <span class="font-normal">–</span>
                                    {{ $timeSlot['end']->format('g:i A') }}
                                </p>
                                <p class="mt-1 text-[11px] font-semibold">{{ \Illuminate\Support\Str::headline($timeSlot['status']) }}</p>
                                @if ($timeSlot['status'] === 'booked')
                                    <ul class="mt-2 divide-y divide-[#E8D9B6]/80 border-t border-[#E8D9B6]/80">
                                        @foreach ($timeSlot['appointments'] as $slotAppointment)
                                            @php
                                                $slotAppointmentDuration = max(1, (int) ($slotAppointment->duration_minutes ?? 60));
                                                $slotAppointmentEnd = $slotAppointment->scheduled_at->copy()->addMinutes($slotAppointmentDuration);
                                            @endphp
                                            <li class="min-w-0 py-1.5" data-testid="booked-slot-appointment">
                                                <p class="truncate text-[11px] font-bold leading-4">{{ $slotAppointment->customerForDisplay()?->name ?: 'Customer unavailable' }}</p>
                                                <p class="truncate text-[10px] leading-4 text-[#8A6B2F]">{{ $slotAppointment->propertyForDisplay()?->title ?: 'Property unavailable' }}</p>
                                                <div class="mt-1 flex flex-wrap items-center justify-between gap-1 text-[10px]">
                                                    <span class="font-semibold tabular-nums">{{ $slotAppointment->scheduled_at->format('g:i A') }}–{{ $slotAppointmentEnd->format('g:i A') }}</span>
                                                    <span class="rounded-full border border-[#E8D9B6] bg-white/80 px-1.5 py-0.5 font-semibold">{{ \Illuminate\Support\Str::headline($slotAppointment->status) }}</span>
                                                </div>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <div class="border-t border-[#E2E8F0] px-4 py-4 sm:px-5">
                        <h4 class="text-xs font-bold uppercase tracking-wide text-slate-600">Appointments</h4>
                        @if ($day['appointments']->isEmpty())
                            <p class="mt-2 text-sm text-slate-500">No appointments scheduled for this day.</p>
                        @else
                            <ul class="mt-3 space-y-2">
                                @foreach ($day['appointments'] as $appointment)
                                    @php
                                        $appointmentDuration = max(1, (int) ($appointment->duration_minutes ?? 60));
                                        $appointmentEnd = $appointment->scheduled_at->copy()->addMinutes($appointmentDuration);
                                    @endphp
                                    <li class="rounded-lg border border-[#E8D9B6] bg-[#FBF8EF]/70 p-3 sm:p-4" data-testid="schedule-appointment">
                                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-bold text-[#0F172A]">{{ $appointment->customerForDisplay()?->name ?: 'Customer unavailable' }}</p>
                                                <p class="mt-1 truncate text-sm text-slate-700">{{ $appointment->propertyForDisplay()?->title ?: 'Property unavailable' }}</p>
                                            </div>
                                            <span class="inline-flex w-fit rounded-full border border-[#E8D9B6] bg-white px-2.5 py-1 text-xs font-semibold text-[#8A6B2F]">
                                                {{ \Illuminate\Support\Str::headline($appointment->status) }}
                                            </span>
                                        </div>
                                        <dl class="mt-3 grid grid-cols-1 gap-2 text-xs sm:grid-cols-3">
                                            <div>
                                                <dt class="font-medium text-slate-500">Date</dt>
                                                <dd class="mt-0.5 font-semibold text-slate-800">{{ $appointment->scheduled_at->format('D, M j, Y') }}</dd>
                                            </div>
                                            <div>
                                                <dt class="font-medium text-slate-500">Time</dt>
                                                <dd class="mt-0.5 font-semibold text-slate-800">{{ $appointment->scheduled_at->format('g:i A') }}–{{ $appointmentEnd->format('g:i A') }}</dd>
                                            </div>
                                            <div>
                                                <dt class="font-medium text-slate-500">Status</dt>
                                                <dd class="mt-0.5 font-semibold text-slate-800">{{ \Illuminate\Support\Str::headline($appointment->status) }}</dd>
                                            </div>
                                        </dl>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </section>
            @endforeach
        </div>
    </div>
@endsection
