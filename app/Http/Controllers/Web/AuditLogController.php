<?php

namespace App\Http\Controllers\Web;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    private const AUDITABLE_TYPES = [
        Appointment::class,
        Inquiry::class,
        Property::class,
        User::class,
    ];

    public function index(Request $request): JsonResponse|View
    {
        $filters = Validator::make($request->only([
            'action',
            'actor',
            'auditable_type',
            'date_from',
            'date_to',
            'per_page',
        ]), [
            'action' => ['nullable', 'string', 'max:50'],
            'actor' => ['nullable', 'integer'],
            'auditable_type' => ['nullable', 'string', Rule::in(self::AUDITABLE_TYPES)],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'per_page' => ['nullable', 'integer', Rule::in([15, 25, 50, 100])],
        ])->after(function ($validator) use ($request): void {
            $dateFrom = $request->input('date_from');
            $dateTo = $request->input('date_to');

            if ($dateFrom && $dateTo && $dateTo < $dateFrom) {
                $validator->errors()->add('date_to', 'The date to field must be a date on or after date from.');
            }

            $actor = $request->input('actor');
            if ($request->expectsJson() && $actor && ! User::query()->whereKey($actor)->exists()) {
                $validator->errors()->add('actor', 'The selected actor is unavailable.');
            }
        })->validate();

        $query = AuditLog::query()->with('user');

        if (! empty($filters['action'])) {
            $query->where('action', $filters['action']);
        }

        if (! empty($filters['actor'])) {
            $query->where('user_id', (int) $filters['actor']);
        }

        if (! empty($filters['auditable_type'])) {
            $query->where('auditable_type', $filters['auditable_type']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        $perPage = (int) ($filters['per_page'] ?? 15);
        $auditLogs = $query->latest('created_at')->latest('id')->paginate($perPage)->withQueryString();

        if ($request->expectsJson()) {
            $auditLogs->through(fn (AuditLog $auditLog): array => [
                'id' => $auditLog->id,
                'user_id' => $auditLog->user_id,
                'action' => $auditLog->action,
                'auditable_type' => $auditLog->auditable_type,
                'auditable_id' => $auditLog->auditable_id,
                'ip_address' => $auditLog->ip_address,
                'created_at' => $auditLog->created_at,
                'user' => $auditLog->user,
            ]);

            return response()->json($auditLogs);
        }

        $selectedActor = ! empty($filters['actor'])
            ? User::query()->find($filters['actor'], ['id', 'name', 'email'])
            : null;

        return view('admin.audit_logs.index', [
            'auditLogs' => $auditLogs,
            'filters' => $filters,
            'selectedActor' => $selectedActor,
            'auditableTypes' => self::AUDITABLE_TYPES,
        ]);
    }

    public function actors(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q', ''));

        if ($search === '') {
            return response()->json([]);
        }

        $term = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);

        $actors = User::query()
            ->select(['id', 'name', 'email'])
            ->withExists('auditLogs')
            ->where(function ($query) use ($term): void {
                $query->whereRaw("name LIKE ? ESCAPE '\\\\'", [$term.'%'])
                    ->orWhereRaw("email LIKE ? ESCAPE '\\\\'", [$term.'%']);
            })
            ->orderByDesc('audit_logs_exists')
            ->orderBy('name')
            ->limit(20)
            ->get();

        return response()->json($actors->map(fn (User $user): array => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'has_audit_logs' => (bool) $user->audit_logs_exists,
        ]));
    }
}
