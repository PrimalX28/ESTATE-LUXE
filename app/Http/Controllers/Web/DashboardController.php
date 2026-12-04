<?php

namespace App\Http\Controllers\Web;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\Property;
use App\Support\AdminDashboardAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class DashboardController
{
    public function __invoke(): View|RedirectResponse
    {

        $user = request()->user();
        $activeRole = request()->attributes->get('activeRole');

        if (request()->routeIs('dashboard')) {
            return redirect()->to(AdminDashboardAccess::dashboardUrlFor($user));
        }

        $stats = [];

        // Existing Admin statistics
        if ($user->can('manage users')) {
            $userCounts = User::query()
                ->selectRaw('COUNT(*) AS total, SUM(CASE WHEN email_verified_at IS NOT NULL THEN 1 ELSE 0 END) AS verified')
                ->first();

            $stats[] = [
                'label' => 'Total users',
                'value' => $userCounts->total,
                'icon' => 'users-round',
                'tone' => 'indigo',
            ];

            $stats[] = [
                'label' => 'Verified accounts',
                'value' => $userCounts->verified,
                'icon' => 'check-circle',
                'tone' => 'emerald',
            ];
        }

        if ($user->can('manage roles')) {
            $stats[] = [
                'label' => 'Roles',
                'value' => Role::query()->where('guard_name', 'web')->count(),
                'icon' => 'shield',
                'tone' => 'amber',
            ];
        }

        if ($user->can('manage permissions')) {
            $stats[] = [
                'label' => 'Permissions',
                'value' => Permission::query()->where('guard_name', 'web')->count(),
                'icon' => 'key-round',
                'tone' => 'violet',
            ];
        }

        $canViewAdminProperties = $user->can(AdminDashboardAccess::SYSTEM_ADMIN_PERMISSION);
        $isActiveAgent = $activeRole?->name === 'Agent';
        $recentProperties = collect();

        // Admin: Recent Properties
        if ($canViewAdminProperties) {
            $recentProperties = Property::query()
                ->with([
                    'category:id,name',
                    'address:id,address_line',
                    'assignments' => function ($query) {
                        $query->whereNull('unassigned_at')
                            ->with('agent:id,name');
                    },
                    'media' => function ($query) {
                        $query->select(
                            'id',
                            'mediable_id',
                            'mediable_type',
                            'file_path',
                            'disk',
                            'mime_type'
                        )->latest();
                    },
                ])
                ->latest()
                ->limit(5)
                ->get([
                    'id',
                    'title',
                    'property_code',
                    'approval_status',
                    'category_id',
                    'address_id',
                    'created_at',
                ]);
        }

        // Agent Property statistics
        if ($isActiveAgent) {
            $propertyQuery = Property::query()
                ->where(function ($query) use ($user) {
                    $query->where('created_by', $user->id)
                        ->orWhereHas('assignments', function ($assignmentQuery) use ($user) {
                            $assignmentQuery
                                ->where('agent_id', $user->id)
                                ->whereNull('unassigned_at');
                        });
                });

            $stats[] = [
                'label' => 'My Properties',
                'value' => (clone $propertyQuery)->count(),
                'icon' => 'house',
                'tone' => 'indigo',
            ];

            $stats[] = [
                'label' => 'Pending Approval',
                'value' => (clone $propertyQuery)->where('approval_status', 'pending')->count(),
                'icon' => 'clock',
                'tone' => 'amber',
            ];

            $stats[] = [
                'label' => 'Approved Properties',
                'value' => (clone $propertyQuery)->where('approval_status', 'approved')->count(),
                'icon' => 'check-circle',
                'tone' => 'emerald',
            ];

            $stats[] = [
                'label' => 'Rejected Properties',
                'value' => (clone $propertyQuery)->where('approval_status', 'rejected')->count(),
                'icon' => 'x-circle',
                'tone' => 'violet',
            ];

            if (! $canViewAdminProperties) {
                $recentProperties = (clone $propertyQuery)
                    ->with([
                        'category:id,name',
                        'address:id,address_line',
                        'assignments' => function ($query) {
                            $query->whereNull('unassigned_at')
                                ->with('agent:id,name');
                        },
                        'media' => function ($query) {
                            $query->select(
                                'id',
                                'mediable_id',
                                'mediable_type',
                                'file_path',
                                'disk',
                                'mime_type'
                            )->latest();
                        },
                    ])
                    ->latest()
                    ->limit(5)
                    ->get([
                        'id',
                        'title',
                        'property_code',
                        'approval_status',
                        'category_id',
                        'address_id',
                        'created_at',
                    ]);
            }
        }

        return view('dashboard', [
            'canManageUsers' => $user->can('manage users'),
            'showRecentProperties' => $canViewAdminProperties || $isActiveAgent,
            'isActiveAgent' => $isActiveAgent,
            'activeRole' => $activeRole,
            'recentUsers' => $user->can('manage users')
                ? User::query()->latest()->limit(6)->get(['id', 'name', 'email', 'created_at'])
                : collect(),
            'stats' => $stats,
            'recentProperties' => $recentProperties,
        ]);
    }
}
