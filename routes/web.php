<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\Web\AppNotificationController;
use App\Http\Controllers\Web\AuditLogController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\CustomerPropertyController;
use App\Http\Controllers\Web\PublicHomeController;
use App\Http\Controllers\Web\ConsultationRequestController;
use App\Http\Controllers\Web\PropertyMandateSubmissionController;
use App\Http\Controllers\Web\PublicAgentImageController;
use App\Http\Controllers\Web\AgencyProfileImageController;
use App\Http\Controllers\Web\AgencyHomeBackgroundImageController;
use App\Http\Controllers\Web\PublicPropertyImageController;
use App\Http\Controllers\Web\CustomerWorkspaceController;
use App\Http\Controllers\Web\CustomerAppointmentController;
use App\Http\Controllers\Web\MessageController;
use App\Http\Controllers\Web\MasterDataCategoryController;
use App\Http\Controllers\Web\MasterDataItemController;
use App\Http\Controllers\Web\PermissionController;
use App\Http\Controllers\Web\RoleController;
use App\Http\Controllers\Web\UserController;
use App\Support\AdminDashboardAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\AddressLocationController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\OwnerController;
use App\Http\Controllers\PropertyListingController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\Admin\AppointmentController;
use App\Http\Controllers\Agent\AppointmentController as AgentAppointmentController;
use App\Http\Controllers\Web\AgencySettingController;
use App\Http\Controllers\Web\PublicAgentController;
use App\Http\Controllers\Web\PublicMapSearchController;
use App\Services\PropertyService;
use App\Models\Appointment;

Route::get('/', function (
    Request $request,
    PublicHomeController $publicHome,
    PropertyService $propertyService
) {
    $user = $request->user();

    if ($user) {
        $destination = AdminDashboardAccess::postLoginUrlFor($user);

        if ($destination !== route('home')) {
            return redirect()->to($destination);
        }
    }

    return $publicHome($request, $propertyService);
})->name('home');
Route::get('/agents', PublicAgentController::class)
    ->middleware('throttle:30,1')
    ->name('agents.index');
Route::get('/agents/{agent}', [PublicAgentController::class, 'show'])
    ->whereNumber('agent')
    ->middleware('throttle:30,1')
    ->name('agents.show');
Route::get('/public/agents/{agent}/images/{media}', [PublicAgentImageController::class, 'show'])
    ->whereNumber('agent')
    ->whereNumber('media')
    ->name('public.agents.images.show');
Route::get('/agency/profile-image', AgencyProfileImageController::class)
    ->name('agency.profile-image');
Route::get('/agency/home-background-image', AgencyHomeBackgroundImageController::class)
    ->name('agency.home-background-image');
Route::post('/consultation-requests', [ConsultationRequestController::class, 'store'])
    ->name('consultation-requests.store')
    ->middleware('throttle:10,1');
Route::post('/property-mandate-submissions', [PropertyMandateSubmissionController::class, 'store'])
    ->name('property-mandate-submissions.store')
    ->middleware('throttle:5,1');

Route::get('/public/properties/{property}/images/{media}', [PublicPropertyImageController::class, 'show'])
    ->whereNumber('property')
    ->whereNumber('media')
    ->name('public.properties.images.show');

Route::get('/properties/map', PublicMapSearchController::class)
    ->name('properties.map');
Route::get('/properties/map/data', [PublicMapSearchController::class, 'data'])
    ->name('properties.map.data');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'active.account', 'verified', 'share.active.role', 'can:access-admin-dashboard'])
    ->name('dashboard');

Route::get('/active-role/recovery', function (Request $request) {
    $availableRoles = AdminDashboardAccess::assignedRoles($request->user());

    if (
        $request->session()->has('active_role_id')
        && ! $availableRoles->contains('id', $request->session()->get('active_role_id'))
    ) {
        $request->session()->forget('active_role_id');
    }

    return view('auth.active-role-recovery', compact('availableRoles'));
})->middleware(['auth', 'active.account'])->name('active-role.recovery');

Route::post('/active-role', function (Request $request) {
    $validated = $request->validate([
        'role_id' => ['required', 'integer'],
    ]);
    $role = AdminDashboardAccess::assignedRoles($request->user())
        ->firstWhere('id', (int) $validated['role_id']);

    abort_unless($role, 403);

    $request->session()->put('active_role_id', $role->getKey());

    return redirect()->route('role.dashboard', [
        'roleSlug' => AdminDashboardAccess::slugFor($role),
    ]);
})->middleware(['auth', 'active.account'])->name('active-role.update');

Route::middleware(['auth', 'active.account'])
    ->prefix('notifications')
    ->name('notifications.')
    ->group(function () {
        Route::get('/', [AppNotificationController::class, 'listing'])->name('index');
        Route::get('/unread-count', [AppNotificationController::class, 'unreadCount'])->name('unread-count');
        Route::post('/read-all', [AppNotificationController::class, 'markAllAsRead'])->name('read-all');
        Route::post('/{notification}/read', [AppNotificationController::class, 'markAsRead'])
            ->whereNumber('notification')
            ->name('read');
    });

Route::middleware(['auth', 'active.account', 'resolve.role.dashboard', 'share.active.role'])
    ->prefix('{roleSlug}')
    ->where(['roleSlug' => '[A-Za-z0-9][A-Za-z0-9-]*'])
    ->name('role.')
    ->group(function () {
        
        Route::get('/dashboard', DashboardController::class)
            ->middleware('verified')
            ->name('dashboard');

        Route::prefix('notifications')
            ->name('notifications.')
            ->group(function () {
                Route::get('/', [AppNotificationController::class, 'center'])
                    ->name('index');

                Route::post('/read-all', [AppNotificationController::class, 'markAllAsReadPage'])
                    ->name('read-all');

                Route::post('/{notification}/read', [AppNotificationController::class, 'markAsReadPage'])
                    ->whereNumber('notification')
                    ->name('read');
            });

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');

        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

        Route::get('/audit-logs', [AuditLogController::class, 'index'])
            ->middleware('can:view audit logs')
            ->name('audit-logs.index');
        Route::get('/audit-logs/actors', [AuditLogController::class, 'actors'])
            ->middleware('can:view audit logs')
            ->name('audit-logs.actors');

        Route::post('/profile/image', [ProfileController::class, 'updateImage'])->name('profile.image.update');

        Route::delete('/profile/image', [ProfileController::class, 'deleteImage'])->name('profile.image.delete');

        Route::delete('/profile/deactivation', [ProfileController::class, 'deactivate'])
            ->name('profile.deactivation');

        Route::prefix('two-factor')
            ->name('twofactor.')
            ->group(function () {
                Route::get('/setup', [TwoFactorController::class, 'setup'])->name('setup');
                Route::post('/enable', [TwoFactorController::class, 'enable'])->name('enable');
                Route::post('/disable', [TwoFactorController::class, 'disable'])->name('disable');
            });

        Route::prefix('users')
            ->name('users.')
            ->middleware('can:manage users')
            ->group(function () {
                Route::get('/', [UserController::class, 'index'])->name('index');
                Route::get('/create', [UserController::class, 'create'])->name('create');
                Route::post('/', [UserController::class, 'store'])->name('store');

                Route::post('/{user}/activate', [UserController::class, 'activate'])
                    ->name('activate');

                Route::post('/{user}/deactivate', [UserController::class, 'deactivate'])
                    ->name('deactivate');

                Route::post('/{user}/assign-agent', [UserController::class, 'assignAgent'])
                    ->name('assign-agent');

                Route::get('/{user}', [UserController::class, 'show'])->name('show');
                Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
                Route::put('/{user}', [UserController::class, 'update'])->name('update');       
        });

        // New User Management UI
        Route::get('/user-management', [UserController::class, 'management'])
            ->middleware('can:manage users')
            ->name('user-management');

        // New Property Management UI
        Route::get('/property-management', [PropertyController::class, 'management'])
            ->name('property-management');

        Route::get('/property-categories', [PropertyController::class, 'categoryManagement'])
            ->name('property-categories.index');
        Route::put('/property-categories/{categoryId}', [PropertyController::class, 'updateCategory'])
            ->whereNumber('categoryId')
            ->name('property-categories.update');
        Route::patch('/property-categories/{categoryId}/toggle', [PropertyController::class, 'toggleCategory'])
            ->whereNumber('categoryId')
            ->name('property-categories.toggle');

        Route::get('/property-features', [PropertyController::class, 'featureManagement'])
            ->name('property-features.index');
        Route::put('/property-features/{featureId}', [PropertyController::class, 'updateFeature'])
            ->whereNumber('featureId')
            ->name('property-features.update');
        Route::patch('/property-features/{featureId}/toggle', [PropertyController::class, 'toggleFeature'])
            ->whereNumber('featureId')
            ->name('property-features.toggle');

        Route::get('/property-types', [PropertyController::class, 'typeManagement'])
            ->name('property-types.index');
        Route::put('/property-types/{typeId}', [PropertyController::class, 'updateType'])
            ->whereNumber('typeId')
            ->name('property-types.update');
        Route::patch('/property-types/{typeId}/toggle', [PropertyController::class, 'toggleType'])
            ->whereNumber('typeId')
            ->name('property-types.toggle');

        Route::get('/add-property', [PropertyController::class, 'adminAddPropertyPage'])
            ->name('add-property');

        Route::prefix('owners')
            ->name('owners.')
            ->group(function () {
                Route::get('/', [OwnerController::class, 'index'])->name('index');
                Route::get('/create', [OwnerController::class, 'create'])->name('create');
                Route::post('/', [OwnerController::class, 'store'])->name('store');
                Route::get('/{owner}/image', [OwnerController::class, 'image'])
                    ->whereNumber('owner')
                    ->name('image');
                Route::get('/{owner}/edit', [OwnerController::class, 'edit'])->name('edit');
                Route::put('/{owner}', [OwnerController::class, 'update'])->name('update');
                Route::delete('/{owner}', [OwnerController::class, 'destroy'])->name('destroy');
            });

        // Customer property catalog and inquiry submission.
        Route::prefix('properties')
            ->name('properties.')
            ->middleware('can:browseAvailable,'.\App\Models\Property::class)
            ->group(function () {
                Route::get('/', [CustomerPropertyController::class, 'index'])->name('index');
                Route::get('/{property}/images/{media}', [CustomerPropertyController::class, 'image'])
                    ->whereNumber('property')
                    ->whereNumber('media')
                    ->name('images.show');
                Route::post('/{property}/favorites', [CustomerPropertyController::class, 'storeFavorite'])
                    ->whereNumber('property')
                    ->name('favorites.store');
                Route::delete('/{property}/favorites', [CustomerPropertyController::class, 'destroyFavorite'])
                    ->whereNumber('property')
                    ->name('favorites.destroy');
                Route::get('/{property}', [CustomerPropertyController::class, 'show'])
                    ->whereNumber('property')
                    ->name('show');
                Route::post('/{property}/inquiries', [CustomerPropertyController::class, 'storeInquiry'])
                    ->whereNumber('property')
                    ->name('inquiries.store');
            });

        // Read-only customer account areas.
        Route::get('/favorites', [CustomerWorkspaceController::class, 'favorites'])
            ->name('favorites.index');

        Route::prefix('customer-appointments')
            ->name('customer-appointments.')
            ->group(function () {
                Route::get('/availability/{property}', [
                    CustomerAppointmentController::class,
                    'availability',
                ])
                    ->whereNumber('property')
                    ->name('availability');

                Route::post('/', [CustomerAppointmentController::class, 'storeViewingRequest'])
                    ->name('store');

                Route::get('/{appointment}/reschedule-requests/availability', [
                    CustomerAppointmentController::class,
                    'rescheduleAvailability',
                ])
                    ->whereNumber('appointment')
                    ->where('roleSlug', 'customer(?:--[0-9]+)?')
                    ->name('reschedule-requests.availability');

                Route::get('/', [CustomerAppointmentController::class, 'listing'])
                    ->name('index');

                Route::get('/{appointment}', [CustomerAppointmentController::class, 'details'])
                    ->whereNumber('appointment')
                    ->name('show');

                Route::patch('/{appointment}/cancel', [
                    CustomerAppointmentController::class,
                    'cancel',
                ])
                    ->whereNumber('appointment')
                    ->where('roleSlug', 'customer(?:--[0-9]+)?')
                    ->name('cancel');

                Route::post('/{appointment}/reschedule-requests', [
                    CustomerAppointmentController::class,
                    'storeRescheduleRequest',
                ])
                    ->whereNumber('appointment')
                    ->where('roleSlug', 'customer(?:--[0-9]+)?')
                    ->name('reschedule-requests.store');

                Route::post('/{appointment}/proposals/{proposal}/response', [
                    CustomerAppointmentController::class,
                    'respondToProposal',
                ])
                    ->whereNumber('appointment')
                    ->whereNumber('proposal')
                    ->where('roleSlug', 'customer(?:--[0-9]+)?')
                    ->name('proposals.respond');

                Route::post('/{appointment}/reschedule-counter-proposals/{proposal}/response', [
                    CustomerAppointmentController::class,
                    'respondToCounterProposal',
                ])
                    ->whereNumber('appointment')
                    ->whereNumber('proposal')
                    ->where('roleSlug', 'customer(?:--[0-9]+)?')
                    ->name('reschedule-counter-proposals.respond');
            });

        Route::prefix('inquiries')
            ->name('inquiries.')
            ->group(function () {
                Route::get('/', [InquiryController::class, 'management'])
                    ->name('index');

                Route::get('/{id}', [InquiryController::class, 'show'])
                    ->whereNumber('id')
                    ->name('show');

                Route::post('/{id}/assign', [InquiryController::class, 'assign'])
                    ->whereNumber('id')
                    ->name('assign');

                Route::delete('/{id}/assign', [InquiryController::class, 'unassign'])
                    ->whereNumber('id')
                    ->name('assign.destroy');

                Route::patch('/{id}/status', [InquiryController::class, 'updateStatus'])
                    ->whereNumber('id')
                    ->name('status.update');

                Route::post('/{id}/messages', [InquiryController::class, 'sendMessage'])
                    ->whereNumber('id')
                    ->name('messages.store');

                Route::post('/{id}/email-reply', [InquiryController::class, 'replyToCustomer'])
                    ->whereNumber('id')
                    ->name('email-reply.store');
            });

        Route::get('/agent-appointments', [AgentAppointmentController::class, 'listing'])
            ->name('agent-appointments.index');

        Route::get('/schedule', [AgentAppointmentController::class, 'schedule'])
            ->where('roleSlug', 'agent(?:--[0-9]+)?')
            ->name('agent-schedule');

        Route::get('/agent-appointments/inquiries/{inquiry}/availability', [
            AgentAppointmentController::class,
            'availability',
        ])
            ->whereNumber('inquiry')
            ->where('roleSlug', 'agent(?:--[0-9]+)?')
            ->name('agent-appointments.inquiries.availability');

        Route::get('/agent-appointments/{appointment}/availability', [
            AgentAppointmentController::class,
            'appointmentAvailability',
        ])
            ->whereNumber('appointment')
            ->where('roleSlug', 'agent(?:--[0-9]+)?')
            ->name('agent-appointments.availability');

        Route::get('/agent-appointments/inquiries/{inquiry}/create', [
            AgentAppointmentController::class,
            'createFromInquiry',
        ])
            ->whereNumber('inquiry')
            ->where('roleSlug', 'agent(?:--[0-9]+)?')
            ->name('agent-appointments.inquiries.create');

        Route::post('/agent-appointments/inquiries/{inquiry}', [
            AgentAppointmentController::class,
            'storeFromInquiry',
        ])
            ->whereNumber('inquiry')
            ->where('roleSlug', 'agent(?:--[0-9]+)?')
            ->name('agent-appointments.inquiries.store');

        Route::get('/agent-appointments/{appointment}', [AgentAppointmentController::class, 'details'])
            ->whereNumber('appointment')
            ->name('agent-appointments.show');

        Route::patch('/agent-appointments/{appointment}/status', [AgentAppointmentController::class, 'updateStatus'])
            ->whereNumber('appointment')
            ->name('agent-appointments.status.update');

        Route::patch('/agent-appointments/{appointment}/cancel', [
            AgentAppointmentController::class,
            'cancelAppointment',
        ])
            ->whereNumber('appointment')
            ->where('roleSlug', 'agent(?:--[0-9]+)?')
            ->name('agent-appointments.cancel');

        Route::post('/agent-appointments/{appointment}/reject', [
            AgentAppointmentController::class,
            'rejectRequest',
        ])
            ->whereNumber('appointment')
            ->where('roleSlug', 'agent(?:--[0-9]+)?')
            ->name('agent-appointments.reject');

        Route::post('/agent-appointments/{appointment}/cancellation-response', [
            AgentAppointmentController::class,
            'respondToCancellationRequest',
        ])
            ->whereNumber('appointment')
            ->where('roleSlug', 'agent(?:--[0-9]+)?')
            ->name('agent-appointments.cancellation-response');

        Route::post('/agent-appointments/{appointment}/proposals', [
            AgentAppointmentController::class,
            'proposeAlternative',
        ])
            ->whereNumber('appointment')
            ->where('roleSlug', 'agent(?:--[0-9]+)?')
            ->name('agent-appointments.proposals.store');

        Route::post('/agent-appointments/{appointment}/customer-reschedule-requests/{proposal}/respond', [
            AgentAppointmentController::class,
            'respondToCustomerRescheduleRequest',
        ])
            ->whereNumber('appointment')
            ->whereNumber('proposal')
            ->where('roleSlug', 'agent(?:--[0-9]+)?')
            ->name('agent-appointments.customer-reschedule-requests.respond');

        Route::patch('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancelAppointment'])
            ->whereNumber('appointment')
            ->middleware('can:viewAny,'.Appointment::class)
            ->name('appointments.cancel');

        Route::post('/appointments/{appointment}/cancellation-response', [
            AppointmentController::class,
            'respondToCancellationRequest',
        ])
            ->whereNumber('appointment')
            ->middleware('can:viewAny,'.Appointment::class)
            ->name('appointments.cancellation-response');

        Route::post('/appointments/{appointment}/assign', [AppointmentController::class, 'assignAgent'])
            ->whereNumber('appointment')
            ->middleware('can:viewAny,'.Appointment::class)
            ->name('appointments.assign');

        Route::post('/appointments/{appointment}/assign-property-agent', [
            AppointmentController::class,
            'assignPropertyAgent',
        ])
            ->whereNumber('appointment')
            ->name('appointments.property-agent.assign');

        Route::get('/appointments/{appointment}/availability', [AppointmentController::class, 'availability'])
            ->whereNumber('appointment')
            ->name('appointments.availability');

        Route::get('/appointments/{appointment}/edit', [AppointmentController::class, 'edit'])
            ->whereNumber('appointment')
            ->name('appointments.edit');

        Route::match(['put', 'patch'], '/appointments/{appointment}', [AppointmentController::class, 'updateDetails'])
            ->whereNumber('appointment')
            ->name('appointments.update');

        Route::get('/appointments/{appointment}', [AppointmentController::class, 'show'])
            ->whereNumber('appointment')
            ->name('appointments.show');

        Route::get('/appointments', [AppointmentController::class, 'management'])
            ->name('appointments.index');

        Route::get('/settings', [AgencySettingController::class, 'edit'])
            ->middleware('can:manage settings')
            ->name('settings.edit');

        Route::put('/settings', [AgencySettingController::class, 'save'])
            ->middleware('can:manage settings')
            ->name('settings.update');

        Route::prefix('roles')
            ->name('roles.')
            ->middleware('can:manage roles')
            ->group(function () {
                Route::get('/', [RoleController::class, 'index'])->name('index');
                Route::get('/create', [RoleController::class, 'create'])->name('create');
                Route::post('/', [RoleController::class, 'store'])->name('store');
                Route::get('/{role}/edit', [RoleController::class, 'edit'])->name('edit');
                Route::put('/{role}', [RoleController::class, 'update'])->name('update');
                Route::delete('/{role}', [RoleController::class, 'destroy'])->name('destroy');
            });

        Route::prefix('permissions')
            ->name('permissions.')
            ->middleware('can:manage permissions')
            ->group(function () {
                Route::get('/', [PermissionController::class, 'index'])->name('index');
                Route::get('/create', [PermissionController::class, 'create'])->name('create');
                Route::post('/', [PermissionController::class, 'store'])->name('store');
                Route::get('/{permission}/edit', [PermissionController::class, 'edit'])->name('edit');
                Route::put('/{permission}', [PermissionController::class, 'update'])->name('update');
                Route::delete('/{permission}', [PermissionController::class, 'destroy'])->name('destroy');
            });
    });


// Dynamic Master Data CRUD.
// Permission is assigned to roles through the existing RBAC system.
// Keep these routes outside the {roleSlug} group because the generic
// parent controller reads the first route parameter as the resource ID.
Route::post('/property-categories', [PropertyController::class, 'storeCategory'])
    ->middleware(['auth', 'active.account', 'share.active.role'])
    ->name('property-categories.store');

Route::post('/property-features', [PropertyController::class, 'storeFeature'])
    ->middleware(['auth', 'active.account', 'share.active.role'])
    ->name('property-features.store');

Route::post('/property-types', [PropertyController::class, 'storeType'])
    ->middleware(['auth', 'active.account', 'share.active.role'])
    ->name('property-types.store');

Route::middleware(['auth', 'active.account', 'share.active.role', 'can:manage master data'])->group(function () {
    Route::prefix('master-data-categories')
        ->name('master-data-categories.')
        ->group(function () {
            Route::get('/create', [MasterDataCategoryController::class, 'createPage'])->name('create');
            Route::get('/', [MasterDataCategoryController::class, 'index'])->name('index');
            Route::get('/{id}', [MasterDataCategoryController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [MasterDataCategoryController::class, 'editPage'])->name('edit');
            Route::post('/', [MasterDataCategoryController::class, 'store'])->name('store');
            Route::put('/{id}', [MasterDataCategoryController::class, 'update'])->name('update');
            Route::delete('/{id}', [MasterDataCategoryController::class, 'destroy'])->name('destroy');
        });

    Route::prefix('master-data-items')
        ->name('master-data-items.')
        ->group(function () {
            Route::get('/create', [MasterDataItemController::class, 'createPage'])->name('create');
            Route::get('/', [MasterDataItemController::class, 'index'])->name('index');
            Route::get('/{id}', [MasterDataItemController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [MasterDataItemController::class, 'editPage'])->name('edit');
            Route::post('/', [MasterDataItemController::class, 'store'])->name('store');
            Route::put('/{id}', [MasterDataItemController::class, 'update'])->name('update');
            Route::delete('/{id}', [MasterDataItemController::class, 'destroy'])->name('destroy');
        });
});



// Property Management Routes
Route::middleware(['auth', 'active.account', 'share.active.role'])
    ->prefix('properties')
    ->name('properties.')
    ->group(function () {

        Route::get('/', [PropertyController::class, 'index'])
            ->name('index');

        // Property CRUD
        Route::get('/{id}/image', [PropertyController::class, 'image'])
            ->name('image');

        Route::post('/{id}/images/{media}/primary', [PropertyController::class, 'setPrimaryImage'])
            ->whereNumber('id')
            ->whereNumber('media')
            ->name('images.primary');

        Route::delete('/{id}/images/{media}', [PropertyController::class, 'destroyGalleryImage'])
            ->whereNumber('id')
            ->whereNumber('media')
            ->name('images.destroy');

        Route::put('/{id}/images/order', [PropertyController::class, 'reorderGalleryImages'])
            ->whereNumber('id')
            ->name('images.reorder');

        Route::delete('/{id}/image', [PropertyController::class, 'removeImage'])
            ->name('image.destroy');

        Route::get('/create', [PropertyController::class, 'createPage'])
            ->name('create');

        Route::post('/', [PropertyController::class, 'store'])
            ->name('store');

        Route::get('/{id}/edit', [PropertyController::class, 'editPage'])
            ->name('edit');

        Route::get('/{id}', [PropertyController::class, 'show'])
            ->name('show');

        Route::put('/{id}', [PropertyController::class, 'update'])
            ->name('update');

        Route::delete('/{id}', [PropertyController::class, 'destroy'])
            ->name('destroy');

        Route::post('/{propertyId}/listings', [PropertyListingController::class, 'store'])
            ->name('listings.store');

        Route::put('/{propertyId}/listings/{listingId}', [PropertyListingController::class, 'update'])
            ->name('listings.update');

        // Admin Approval Workflow
        Route::post('/{id}/approve', [PropertyController::class, 'approve'])
            ->name('approve');

        Route::post('/{id}/reject', [PropertyController::class, 'reject'])
            ->name('reject');

        Route::delete('/{id}/assign', [PropertyController::class, 'unassign'])
            ->name('assign.destroy');

        // Agent Assignment Workflow
        Route::get('/{id}/assign', [PropertyController::class, 'assignPage'])
            ->name('assign');

        Route::post('/{id}/assign', [PropertyController::class, 'assign'])
            ->name('assign.store');


            
});


Route::get('/profile/image/{user}', [ProfileController::class, 'image'])
    ->middleware(['auth', 'active.account'])
    ->name('profile.image');

Route::middleware(['auth', 'active.account', 'share.active.role'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/image', [ProfileController::class, 'updateImage'])->name('profile.image.update');
    Route::delete('/profile/image', [ProfileController::class, 'deleteImage'])->name('profile.image.delete');
});

foreach ([
    'users' => 'manage users',
    'roles' => 'manage roles',
    'permissions' => 'manage permissions',
] as $resource => $permission) {
    Route::any("/{$resource}/{path?}", function (Request $request, ?string $path = null) use ($resource) {
        $role = AdminDashboardAccess::activeRole($request->user());
        abort_unless($role, 403);

        $suffix = $path === null || $path === ''
            ? ''
            : '/'.implode('/', array_map('rawurlencode', explode('/', trim($path, '/'))));
        $target = '/'.AdminDashboardAccess::slugFor($role)."/{$resource}{$suffix}";
        $query = $request->getQueryString();

        return redirect()->to($query ? "{$target}?{$query}" : $target, 307);
    })
        ->where('path', '.*')
        ->middleware(['auth', 'active.account', 'share.active.role', "can:{$permission}"])
        ->name("legacy.{$resource}");
}

Route::prefix('messages')
    ->name('messages.')
    ->middleware(['auth', 'active.account', 'can:manage messages'])
    ->group(function () {
        Route::get('/', [MessageController::class, 'index'])->name('index');
        Route::get('/create', [MessageController::class, 'create'])->name('create');
        Route::post('/', [MessageController::class, 'store'])->name('store');
        Route::get('/{message}/edit', [MessageController::class, 'edit'])->name('edit');
        Route::put('/{message}', [MessageController::class, 'update'])->name('update');
        Route::delete('/{message}/{key}', [MessageController::class, 'destroy'])->name('destroy');
    });

Route::middleware(['auth', 'active.account'])->group(function () {
    Route::prefix('address-locations')->name('address-locations.')->group(function () {
        Route::get('/countries/{country}/states', [AddressLocationController::class, 'states'])
            ->name('states');

        Route::get('/states/{state}/districts', [AddressLocationController::class, 'districts'])
            ->name('districts');

        Route::get('/districts/{district}/townships', [AddressLocationController::class, 'townships'])
            ->name('townships');

        Route::get('/townships/{township}/wards', [AddressLocationController::class, 'wards'])
            ->name('wards');
    });
});

require __DIR__.'/auth.php';


