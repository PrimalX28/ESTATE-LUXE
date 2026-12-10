<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\Property;
use App\Services\PropertyService;
use App\Services\users as UserAdministrationService;
use App\Services\AppointmentService;
use App\Support\AdminDashboardAccess;
use App\Support\CustomerRole;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function __construct(
        private readonly PropertyService $propertyService,
        private readonly UserAdministrationService $userAdministrationService,
        private readonly AppointmentService $appointmentService
    ) {
        parent::__construct($propertyService);
    }

    public function __invoke(): View|RedirectResponse
    {

        $user = request()->user();
        $activeRole = request()->attributes->get('activeRole');

        if (request()->routeIs('dashboard')) {
            return redirect()->to(AdminDashboardAccess::dashboardUrlFor($user));
        }

        // The customer workspace has its own premium overview. Admin and
        // Agent dashboards below keep their existing behaviour untouched.
        if ($activeRole?->name === CustomerRole::NAME) {
            return $this->customerDashboard($user, $activeRole);
        }

        $isAdminDashboardRole = AdminDashboardAccess::isAdminDashboardRole($activeRole);
        $userAdministrationSummary = $isAdminDashboardRole && $user->can('manage users')
            ? $this->userAdministrationService->administrationSummaryCounts()
            : null;

        $stats = [];

        // Existing Admin statistics
        if ($user->can('manage users')) {
            if ($userAdministrationSummary !== null) {
                $totalUsers = $userAdministrationSummary['total'];
                $verifiedUsers = User::query()->whereNotNull('email_verified_at')->count();
            } else {
                $userCounts = User::query()
                    ->selectRaw('COUNT(*) AS total, SUM(CASE WHEN email_verified_at IS NOT NULL THEN 1 ELSE 0 END) AS verified')
                    ->first();
                $totalUsers = $userCounts->total;
                $verifiedUsers = $userCounts->verified;
            }

            $stats[] = [
                'label' => 'Total users',
                'value' => $totalUsers,
                'icon' => 'users-round',
                'tone' => 'indigo',
            ];

            $stats[] = [
                'label' => 'Verified accounts',
                'value' => $verifiedUsers,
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
        $propertyStatistics = null;
        if ($isAdminDashboardRole && $canViewAdminProperties && $activeRole instanceof Role) {
            $propertyStatistics = $this->propertyService->getManagementStatisticsByRole($activeRole->name);
        }

        $isActiveAgent = $activeRole?->name === 'Agent';
        $recentProperties = collect();
        $appointmentSummary = null;
        $appointmentStats = [];

        // Agent appointment summary only counts appointments with an active
        // assignment belonging to the authenticated Agent. Admin dashboards
        // keep their existing metrics untouched.
        if ($isActiveAgent) {
            $appointmentSummary = $this->appointmentService->getAgentAppointmentSummary($user);

            $appointmentStats = [
                [
                    'key' => 'total',
                    'label' => 'Total Assigned',
                    'value' => $appointmentSummary['total'],
                    'icon' => 'calendar-check',
                    'tone' => 'indigo',
                ],
                [
                    'key' => 'pending',
                    'label' => 'Pending',
                    'value' => $appointmentSummary['pending'],
                    'icon' => 'clock-3',
                    'tone' => 'amber',
                ],
                [
                    'key' => 'confirmed',
                    'label' => 'Confirmed',
                    'value' => $appointmentSummary['confirmed'],
                    'icon' => 'check-circle',
                    'tone' => 'violet',
                ],
                [
                    'key' => 'completed',
                    'label' => 'Completed',
                    'value' => $appointmentSummary['completed'],
                    'icon' => 'check',
                    'tone' => 'emerald',
                ],
                [
                    'key' => 'upcoming',
                    'label' => 'Upcoming',
                    'value' => $appointmentSummary['upcoming'],
                    'icon' => 'arrow-up-right',
                    'tone' => 'indigo',
                ],
            ];
        }

        // Admin: Recent Properties
        if ($canViewAdminProperties) {
            $propertyQuery = Property::query()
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
                ]);
            $propertyColumns = [
                'id',
                'title',
                'property_code',
                'approval_status',
                'category_id',
                'address_id',
                'created_at',
            ];

            if ($isAdminDashboardRole) {
                $propertyQuery->with('creator:id,name');
                $propertyColumns[] = 'created_by';
            }

            $recentProperties = $propertyQuery
                ->latest()
                ->limit(5)
                ->get($propertyColumns);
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

        $dashboardView = $isAdminDashboardRole
            ? 'admin.admin_dashboard'
            : 'dashboard';

        $viewData = [
            'canManageUsers' => $user->can('manage users'),
            'showRecentProperties' => $canViewAdminProperties || $isActiveAgent,
            'isActiveAgent' => $isActiveAgent,
            'activeRole' => $activeRole,
            'recentUsers' => $user->can('manage users')
                ? User::query()->latest()->limit(6)->get(['id', 'name', 'email', 'created_at'])
                : collect(),
            'stats' => $stats,
            'recentProperties' => $recentProperties,
        ];

        if ($isActiveAgent) {
            $viewData['appointmentSummary'] = $appointmentSummary;
            $viewData['appointmentStats'] = $appointmentStats;
            $viewData['agentAppointmentsUrl'] = route('role.agent-appointments.index', [
                'roleSlug' => AdminDashboardAccess::slugFor($activeRole),
            ]);
        }

        if ($isAdminDashboardRole) {
            $profileInitials = collect(explode(' ', trim($user->name)))
                ->filter()
                ->take(2)
                ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                ->implode('');

            $viewData += [
                'dashboardUser' => $user,
                'profileInitials' => $profileInitials !== '' ? $profileInitials : '—',
                'propertyStatistics' => $propertyStatistics,
                'userAdministrationSummary' => $userAdministrationSummary,
            ];
        }

        return view($dashboardView, $viewData);
    }

    /**
     * Build the read-only data used by the customer overview. Every workflow
     * query is scoped to the authenticated customer, and property discovery
     * only includes approved properties that have an available listing.
     */
    private function customerDashboard(User $user, ?Role $activeRole): View
    {
        $userId = (int) $user->getKey();

        $inquiryIds = DB::table('inquiries')->where('customer_id', $userId)->pluck('id');
        $dealIds = $inquiryIds->isEmpty()
            ? collect()
            : DB::table('deals')->whereIn('inquiry_id', $inquiryIds)->pluck('id');

        $summary = [
            [
                'label' => 'Total inquiries',
                'value' => DB::table('inquiries')
                    ->where('customer_id', $userId)
                    ->count(),
                'icon' => 'message-square',
                'hint' => 'Inquiries submitted from your account',
            ],
        ];

        // Discovery is policy-gated by the read-only customer catalog ability.
        $canBrowseProperties = Gate::forUser($user)->allows('browseAvailable', Property::class);
        $availablePropertiesCount = 0;
        $featuredProperties = collect();

        if ($canBrowseProperties) {
            $catalog = $this->propertyService->getAvailableCatalog([], 6);
            $availablePropertiesCount = $catalog->total();

            $featuredProperties = collect($catalog->items())
                ->map(function (Property $property): array {
                    $listing = $property->listings->first(
                        fn ($candidate): bool => strtolower((string) $candidate->listing_status) === 'available'
                    );
                    $purpose = strtolower((string) $listing?->purpose);

                    return [
                        'id' => $property->id,
                        'title' => $property->title,
                        'category' => $property->category?->name ?? 'Property',
                        'location' => $property->address?->address_line ?? 'Location on request',
                        'bedrooms' => $property->bedrooms,
                        'bathrooms' => $property->bathrooms,
                        'area' => $property->area,
                        'area_unit' => $property->area_unit,
                        'purpose_label' => $listing?->purpose
                            ? (str_contains($purpose, 'rent') ? 'For rent' : 'For sale')
                            : null,
                        'price' => $listing?->price,
                        'currency' => $listing?->currency ?? 'MMK',
                    ];
                });
        }

        $activities = collect();

        foreach (DB::table('inquiries')->where('customer_id', $userId)->latest('created_at')->limit(5)->get() as $inquiry) {
            $activities->push([
                'icon' => 'message-square',
                'title' => 'Inquiry submitted',
                'description' => $inquiry->subject ?: 'Property inquiry',
                'status' => $inquiry->status,
                'at' => $inquiry->created_at,
            ]);
        }

        if ($inquiryIds->isNotEmpty()) {
            foreach (DB::table('appointments')->whereIn('inquiry_id', $inquiryIds)->latest('created_at')->limit(5)->get() as $appointment) {
                $activities->push([
                    'icon' => 'calendar-check',
                    'title' => 'Appointment '.$appointment->status,
                    'description' => $appointment->scheduled_at
                        ? 'Viewing scheduled for '.Carbon::parse($appointment->scheduled_at)->format('M j, Y g:i A')
                        : 'Property viewing request',
                    'status' => $appointment->status,
                    'at' => $appointment->updated_at ?? $appointment->created_at,
                ]);
            }

            foreach (DB::table('deals')->whereIn('inquiry_id', $inquiryIds)->latest('created_at')->limit(5)->get() as $deal) {
                $activities->push([
                    'icon' => 'handshake',
                    'title' => 'Deal '.$deal->status,
                    'description' => 'Agreed amount '.($deal->currency ?: 'MMK').' '.number_format((float) $deal->agreed_amount),
                    'status' => $deal->status,
                    'at' => $deal->updated_at ?? $deal->created_at,
                ]);
            }
        }

        if ($dealIds->isNotEmpty()) {
            foreach (DB::table('contracts')->whereIn('deal_id', $dealIds)->latest('created_at')->limit(5)->get() as $contract) {
                $activities->push([
                    'icon' => 'file-text',
                    'title' => 'Contract '.$contract->status,
                    'description' => 'Contract '.$contract->contract_number,
                    'status' => $contract->status,
                    'at' => $contract->updated_at ?? $contract->created_at,
                ]);
            }
        }

        $activities = $activities
            ->filter(fn (array $activity): bool => filled($activity['at']))
            ->sortByDesc(fn (array $activity): string => (string) $activity['at'])
            ->take(6)
            ->values()
            ->map(function (array $activity): array {
                $activity['time'] = Carbon::parse($activity['at'])->diffForHumans();

                return $activity;
            });

        $notifications = DB::table('notifications')
            ->where('user_id', $userId)
            ->latest('created_at')
            ->limit(6)
            ->get()
            ->map(fn ($notification): array => [
                'title' => $notification->title,
                'message' => $notification->message,
                'read' => $notification->read_at !== null,
                'time' => $notification->created_at
                    ? Carbon::parse($notification->created_at)->diffForHumans()
                    : null,
            ]);

        $unreadNotifications = DB::table('notifications')
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->count();

        return view('customer-dashboard', [
            'summary' => $summary,
            'featuredProperties' => $featuredProperties,
            'availablePropertiesCount' => $availablePropertiesCount,
            'activities' => $activities,
            'notifications' => $notifications,
            'unreadNotifications' => $unreadNotifications,
            'profileUrl' => AdminDashboardAccess::profileUrlFor($user),
            'browsePropertiesUrl' => $activeRole
                ? route('role.properties.index', [
                    'roleSlug' => AdminDashboardAccess::slugFor($activeRole),
                ])
                : route('home'),
        ]);
    }
}
