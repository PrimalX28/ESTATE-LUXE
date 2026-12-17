<?php

namespace App\Support;

use App\Models\Appointment;

class AppointmentStatus
{
    /**
     * Tailwind classes for appointment status badges.
     */
    public static function classes(?string $status): string
    {
        return match ($status) {
            Appointment::STATUS_REQUESTED,
            Appointment::STATUS_PENDING_CONFIRMATION,
            Appointment::STATUS_CANCELLATION_PENDING => 'border-amber-200 bg-amber-50 text-amber-700',
            Appointment::STATUS_ASSIGNED => 'border-indigo-200 bg-indigo-50 text-indigo-700',
            Appointment::STATUS_CONFIRMED => 'border-blue-200 bg-blue-50 text-blue-700',
            Appointment::STATUS_IN_PROGRESS => 'border-cyan-200 bg-cyan-50 text-cyan-700',
            Appointment::STATUS_COMPLETED => 'border-emerald-200 bg-emerald-50 text-emerald-700',
            Appointment::STATUS_CANCELLED,
            Appointment::STATUS_REJECTED => 'border-rose-200 bg-rose-50 text-rose-700',
            Appointment::STATUS_RESCHEDULED => 'border-purple-200 bg-purple-50 text-purple-700',
            Appointment::STATUS_NO_SHOW => 'border-slate-300 bg-slate-100 text-slate-700',
            default => 'border-slate-200 bg-slate-50 text-slate-700',
        };
    }
}
