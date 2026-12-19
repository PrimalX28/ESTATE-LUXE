<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Favorite;
use App\Models\Inquiry;
use App\Models\Media;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\Property;
use App\Services\InquiryService;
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
        private readonly AppointmentService $appointmentService,
        private readonly InquiryService $inquiryService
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

        // Admin workflow statistics and recent activity are permission-aware.
        // Each dataset is only queried when the active Admin can access its
        // corresponding module, so the dashboard never leaks a hidden module.
        $canViewInquiries = $isAdminDashboardRole && $user->can('viewAny', Inquiry::class);
        $inquiryStatistics = null;
        $recentInquiries = collect();
        if ($canViewInquiries && $activeRole instanceof Role) {
            $inquiryStatistics = $this->inquiryService->getManagementStatisticsByRole($activeRole->name);
            $inquiryStatistics['open_inquiries'] = max(
                0,
                $inquiryStatistics['total_inquiries'] - $inquiryStatistics['closed_inquiries']
            );

            $recentInquiries = Inquiry::query()
                ->with([
                    'customer:id,name',
                    'propertyListing:id,property_id',
                    'propertyListing.property:id,title',
                    'currentAssignment.agent:id,name',
                ])
                ->latest('created_at')
                ->limit(5)
                ->get(['id', 'customer_id', 'property_listing_id', 'subject', 'status', 'created_at']);
        }

        $canViewAppointments = $isAdminDashboardRole && $user->can('viewAny', Appointment::class);
        $appointmentStatistics = null;
        $upcomingAppointments = collect();
        if ($canViewAppointments) {
            $appointmentStatistics = Appointment::query()
                ->selectRaw('COUNT(*) AS total_appointments')
                ->selectRaw(
                    'COUNT(CASE WHEN scheduled_at > ? AND status NOT IN (?, ?, ?, ?) THEN 1 END) AS upcoming_appointments',
                    [
                        now(),
                        Appointment::STATUS_COMPLETED,
                        Appointment::STATUS_CANCELLED,
                        Appointment::STATUS_REJECTED,
                        Appointment::STATUS_NO_SHOW,
                    ]
                )
                ->first();

            $upcomingAppointments = Appointment::query()
                ->with([
                    'customer:id,name',
                    'property:id,title',
                    'inquiry:id,customer_id,property_listing_id',
                    'inquiry.customer:id,name',
                    'inquiry.propertyListing:id,property_id',
                    'inquiry.propertyListing.property:id,title',
                    'property.activeAssignment.agent:id,name',
                    'activeAssignment.agent:id,name',
                ])
                ->where('scheduled_at', '>', now())
                ->whereNotIn('status', [
                    Appointment::STATUS_COMPLETED,
                    Appointment::STATUS_CANCELLED,
                    Appointment::STATUS_REJECTED,
                    Appointment::STATUS_NO_SHOW,
                ])
                ->orderBy('scheduled_at')
                ->limit(5)
                ->get(['id', 'inquiry_id', 'customer_id', 'property_id', 'scheduled_at', 'status']);
        }

        $isActiveAgent = $activeRole?->name === 'Agent';
        $recentProperties = collect();
        $appointmentSummary = null;
        $appointmentStats = [];
        $agentInquiryStatistics = null;
        $recentAgentInquiries = collect();

        // Agent appointment summary only counts appointments with an active
        // assignment belonging to the authenticated Agent. Admin dashboards
        // keep their existing metrics untouched.
        if ($isActiveAgent) {
            $appointmentSummary = $this->appointmentService->getAgentAppointmentSummary($user);
            $agentInquiryStatistics = $this->inquiryService->getManagementStatisticsByRole($activeRole->name);
            $recentAgentInquiries = $this->inquiryService
                ->getPaginatedInquiriesByRole($activeRole->name, [], 5)
                ->getCollection();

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

        // Admin: Recent Properties. The dashboard table only renders the
        // category, creator and approval fields, so relationships that are
        // not displayed are intentionally not eager loaded.
        if ($canViewAdminProperties && ! $isActiveAgent) {
            $propertyQuery = Property::query()
                ->with('category:id,name');
            $propertyColumns = [
                'id',
                'title',
                'property_code',
                'approval_status',
                'category_id',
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
                ->whereHas('assignments', function ($assignmentQuery) use ($user) {
                    $assignmentQuery
                        ->where('agent_id', $user->id)
                        ->whereNull('unassigned_at');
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
                            'mime_type',
                            'alt_text',
                            'is_primary',
                            'sort_order'
                        )
                            ->whereIn('mime_type', Media::IMAGE_MIME_TYPES)
                            ->orderByDesc('is_primary')
                            ->orderBy('sort_order');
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
            $viewData['agentInquiryStatistics'] = $agentInquiryStatistics;
            $viewData['recentAgentInquiries'] = $recentAgentInquiries;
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
                'roleSlug' => $activeRole instanceof Role
                    ? AdminDashboardAccess::slugFor($activeRole)
                    : 'admin',
                'propertyStatistics' => $propertyStatistics,
                'userAdministrationSummary' => $userAdministrationSummary,
                'canViewAdminProperties' => $canViewAdminProperties,
                'canViewInquiries' => $canViewInquiries,
                'inquiryStatistics' => $inquiryStatistics,
                'recentInquiries' => $recentInquiries,
                'canViewAppointments' => $canViewAppointments,
                'appointmentStatistics' => $appointmentStatistics,
                'upcomingAppointments' => $upcomingAppointments,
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
        $roleSlug = $activeRole
            ? AdminDashboardAccess::slugFor($activeRole)
            : CustomerRole::NAME;

        $inquiries = $this->inquiryService
            ->getPaginatedInquiriesByRole(CustomerRole::NAME, [], 6);
        $appointments = $this->appointmentService
            ->getCustomerListing($user, [], 6)['appointments'];
        $summary = [
            [
                'label' => 'Total inquiries',
                'value' => $inquiries->total(),
                'icon' => 'message-square',
                'hint' => 'Inquiries submitted from your account',
                'empty' => 'No inquiries yet',
                'url' => route('role.inquiries.index', ['roleSlug' => $roleSlug]),
            ],
            [
                'label' => 'Total appointments',
                'value' => $appointments->total(),
                'icon' => 'calendar-check',
                'hint' => 'Property viewing requests',
                'empty' => 'No appointments yet',
                'url' => route('role.customer-appointments.index', ['roleSlug' => $roleSlug]),
            ],
        ];

        // Discovery is policy-gated by the read-only customer catalog ability.
        $canBrowseProperties = Gate::forUser($user)->allows('browseAvailable', Property::class);
        $availablePropertiesCount = 0;
        $featuredProperties = collect();

        if ($canBrowseProperties) {
            $catalog = $this->propertyService->getAvailableCatalog([], 6);
            $availablePropertiesCount = $catalog->total();
            $catalogPropertyIds = collect($catalog->items())->pluck('id');
            $favoritePropertyIds = Favorite::query()
                ->where('user_id', $user->getKey())
                ->whereIn('property_id', $catalogPropertyIds)
                ->pluck('property_id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            $featuredProperties = collect($catalog->items())
                ->map(function (Property $property) use ($roleSlug, $favoritePropertyIds): array {
                    $listing = $property->listings->first(
                        fn ($candidate): bool => strtolower((string) $candidate->listing_status) === 'available'
                    );
                    $purpose = strtolower((string) $listing?->purpose);
                    $mediaImages = $property->media
                        ->filter(fn (Media $media): bool => $media->disk === 'private'
                            && in_array($media->mime_type, Media::IMAGE_MIME_TYPES, true))
                        ->values();
                    $images = $mediaImages
                        ->map(fn (Media $media): array => [
                            'id' => (int) $media->id,
                            'url' => route('role.properties.images.show', [
                                'roleSlug' => $roleSlug,
                                'property' => $property->id,
                                'media' => $media->id,
                            ]),
                            'alt' => $media->alt_text ?: $property->title,
                            'is_primary' => (bool) $media->is_primary,
                        ])
                        ->values()
                        ->all();
                    $primaryImage = $mediaImages->first(
                        fn (Media $media): bool => (bool) $media->is_primary
                    ) ?? $mediaImages->first();

                    return [
                        'id' => $property->id,
                        'title' => $property->title,
                        'category' => $property->category?->name ?? 'Property',
                        'location' => $property->address?->address_line ?? 'Location on request',
                        'image' => $primaryImage ? [
                            'url' => route('role.properties.images.show', [
                                'roleSlug' => $roleSlug,
                                'property' => $property->id,
                                'media' => $primaryImage->id,
                            ]),
                            'alt' => $primaryImage->alt_text ?: $property->title,
                        ] : null,
                        'images' => $images,
                        'is_favorite' => in_array((int) $property->getKey(), $favoritePropertyIds, true),
                        'favorite_url' => route('role.properties.favorites.store', [
                            'roleSlug' => $roleSlug,
                            'property' => $property->id,
                        ]),
                        'unfavorite_url' => route('role.properties.favorites.destroy', [
                            'roleSlug' => $roleSlug,
                            'property' => $property->id,
                        ]),
                        'bedrooms' => $property->bedrooms,
                        'bathrooms' => $property->bathrooms,
                        'land_area' => $property->land_area,
                        'land_area_unit' => $property->land_area_unit,
                        'floor_area' => $property->floor_area,
                        'floor_area_unit' => $property->floor_area_unit,
                        'purpose_label' => $listing?->purpose
                            ? (str_contains($purpose, 'rent') ? 'For rent' : 'For sale')
                            : null,
                        'price' => $listing?->price,
                        'currency' => $listing?->currency ?? 'MMK',
                    ];
                });
        }

        $activities = collect();

        foreach ($inquiries->getCollection() as $inquiry) {
            $activities->push([
                'icon' => 'message-square',
                'title' => 'Inquiry submitted',
                'description' => $inquiry->subject ?: 'Property inquiry',
                'status' => $this->activityStatusLabel($inquiry->status),
                'at' => $inquiry->created_at,
            ]);
        }

        foreach ($appointments->getCollection() as $appointment) {
            $activities->push([
                'icon' => 'calendar-check',
                'title' => 'Appointment',
                'description' => $appointment->scheduled_at
                    ? 'Scheduled for '.$appointment->scheduled_at->format('M j, Y g:i A')
                    : 'Property viewing request',
                'status' => $this->activityStatusLabel($appointment->status),
                'at' => $appointment->updated_at ?? $appointment->created_at,
            ]);
        }

        foreach ($deals->getCollection() as $deal) {
            $activities->push([
                'icon' => 'handshake',
                'title' => 'Deal',
                'description' => 'Agreed amount '.($deal->currency ?: 'MMK').' '.number_format((float) $deal->agreed_amount),
                'status' => $this->activityStatusLabel($deal->status),
                'at' => $deal->updated_at ?? $deal->created_at,
            ]);
        }

        foreach ($contracts->getCollection() as $contract) {
            $activities->push([
                'icon' => 'file-text',
                'title' => 'Contract',
                'description' => 'Contract '.$contract->contract_number,
                'status' => $this->activityStatusLabel($contract->status),
                'at' => $contract->updated_at ?? $contract->created_at,
            ]);
        }

        $activities = $activities
            ->filter(fn (array $activity): bool => filled($activity['at']))
            ->sortByDesc(fn (array $activity): string => (string) $activity['at'])
            ->take(6)
            ->values()
            ->map(function (array $activity): array {
                $activity['time'] = Carbon::parse($activity['at'])->diffForHumans();
                $activity['date'] = Carbon::parse($activity['at'])->format('M j, Y');
                $activity['iso_at'] = Carbon::parse($activity['at'])->toIso8601String();

                return $activity;
            });

        $notifications = DB::table('notifications')
            ->where('user_id', $userId)
            ->latest('created_at')
            ->limit(6)
            ->get()
            ->map(fn ($notification): array => [
                'id' => (int) $notification->id,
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

    private function activityStatusLabel(?string $status): string
    {
        return ucwords(str_replace('_', ' ', (string) $status));
    }

}
