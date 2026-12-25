<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Http\Requests\DeactivateAccountRequest;
use App\Models\User;
use App\Services\AuditLogService;
use App\Support\AdminDashboardAccess;
use App\Services\AccountDeactivationService;
use App\Traits\HasMedia;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    use AuthorizesRequests;
    use HasMedia;

    public function __construct(private AuditLogService $auditLogService) {}

    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View|RedirectResponse
    {
        $this->authorize('view', $request->user());

        if ($redirect = $this->legacyProfileRedirect($request)) {
            return $redirect;
        }

        $user = $request->user();

        $user->loadMissing(['roles', 'media']);

        $activeRole = AdminDashboardAccess::activeRole($user);

        if ($request->routeIs('role.profile') && AdminDashboardAccess::isAdminDashboardRole($activeRole)) {
            $profileInitials = collect(preg_split('/\s+/', trim($user->name)) ?: [])
                ->filter()
                ->take(2)
                ->map(fn (string $part): string => Str::upper(Str::substr($part, 0, 1)))
                ->implode('') ?: '—';

            return view('admin.admin_profile', compact('user', 'activeRole', 'profileInitials'));
        }

        return view('profile.edit', [
            'user' => $user,
            'roleDashboard' => $request->routeIs('role.profile'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, ?string $roleSlug = null): RedirectResponse
    {
        if ($redirect = $this->legacyProfileRedirect($request)) {
            return $redirect;
        }

        $this->authorize('update', $request->user());

        DB::transaction(function () use ($request): void {
            $user = $request->user();
            $oldValues = [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'email_verified' => $user->email_verified_at !== null,
            ];

            $user->fill($request->validated());

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            if (! $user->isDirty()) {
                return;
            }

            $user->save();
            $newValues = [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'email_verified' => $user->email_verified_at !== null,
            ];

            $this->auditLogService->record(
                action: 'user.profile_updated',
                auditable: $user,
                oldValues: $oldValues,
                newValues: $newValues
            );
        });

        return Redirect::to($this->profileUrl($roleSlug))->with('status', 'profile-updated');
    }

    public function updateImage(Request $request, ?string $roleSlug = null): RedirectResponse
    {
        if ($redirect = $this->legacyProfileRedirect($request)) {
            return $redirect;
        }

        $user = $request->user();
        $this->authorize('update', $user);

        $validated = $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $this->updateMedia($user, $validated['image']);

        return Redirect::to($this->profileUrl($roleSlug))->with('status', 'profile-image-updated');
    }

    public function deleteImage(Request $request, ?string $roleSlug = null): RedirectResponse
    {
        if ($redirect = $this->legacyProfileRedirect($request)) {
            return $redirect;
        }

        $user = $request->user();
        $this->authorize('update', $user);

        $this->deleteMedia($user);

        return Redirect::to($this->profileUrl($roleSlug))->with('status', 'profile-image-removed');
    }

    public function deactivate(
        DeactivateAccountRequest $request,
        AccountDeactivationService $deactivationService,
        ?string $roleSlug = null
    ): RedirectResponse {
        $authenticatedUser = $request->user();

        $deactivationService->deactivateSelf(
            $authenticatedUser,
            (string) $request->validated()['current_password'],
            'Self-service account deactivation'
        );

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to(route('home'))
            ->with('status', 'account-deactivated');
    }

    

    public function image(Request $request, User $user): StreamedResponse
    {
        $this->authorize('view', $user);

        $media = $user->profileImage();

        if (! $media) {
            abort(404);
        }

        $disk = Storage::disk($media->disk);

        if (! $disk->exists($media->file_path)) {
            abort(404);
        }

        return response()->stream(function () use ($disk, $media): void {
            $stream = $disk->readStream($media->file_path);

            if ($stream === false) {
                abort(404);
            }

            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $media->mime_type,
            'Content-Disposition' => 'inline; filename="' . addslashes($media->original_name) . '"',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    private function profileUrl(?string $roleSlug): string
    {
        return $roleSlug
            ? route('role.profile', ['roleSlug' => $roleSlug])
            : AdminDashboardAccess::profileUrlFor(request()->user());
    }

    private function legacyProfileRedirect(Request $request): ?RedirectResponse
    {
        if (! $request->routeIs('profile.*')) {
            return null;
        }

        $role = AdminDashboardAccess::activeRole($request->user());

        return $role
            ? Redirect::to(route('role.profile', ['roleSlug' => AdminDashboardAccess::slugFor($role)]), 307)
            : null;
    }
}
