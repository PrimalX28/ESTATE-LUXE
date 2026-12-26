<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAgencySettingRequest;
use App\Models\Address;
use App\Models\AgencySetting;
use App\Models\Country;
use App\Models\District;
use App\Models\State;
use App\Models\Township;
use App\Models\Ward;
use App\Services\AgencySettingService;
use DateTimeZone;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class AgencySettingController extends Controller
{
    protected AgencySettingService $agencySettingService;

    public function __construct(
        AgencySettingService $service
    ) {
        $this->agencySettingService = $service;
    }

    public function edit(): View
    {
        $this->authorize('viewAny', AgencySetting::class);

        $setting = $this->agencySettingService->get();
        $setting ??= new AgencySetting([
            'id' => 1,
            'agency_name' => AgencySettingService::DEFAULT_AGENCY_NAME,
            'currency' => 'MMK',
            'timezone' => 'Asia/Yangon',
        ]);
        $setting->agency_name = $this->agencySettingService->resolveAgencyName($setting);

        $address = $setting->address ?? new Address();
        $locationIds = [
            'country_id' => old('country_id', $address->ward?->township?->district?->stateRegion?->country_id),
            'state_id' => old('state_id', $address->ward?->township?->district?->stateRegion?->id),
            'district_id' => old('district_id', $address->ward?->township?->district?->id),
            'township_id' => old('township_id', $address->ward?->township?->id),
            'ward_id' => old('ward_id', $address->ward_id),
        ];
        $locationOptions = [
            'state_id' => $locationIds['country_id']
                ? State::query()->where('country_id', $locationIds['country_id'])->orderBy('name')->get(['id', 'name'])
                : collect(),
            'district_id' => $locationIds['state_id']
                ? District::query()->where('state_region_id', $locationIds['state_id'])->orderBy('name')->get(['id', 'name'])
                : collect(),
            'township_id' => $locationIds['district_id']
                ? Township::query()->where('district_id', $locationIds['district_id'])->orderBy('name')->get(['id', 'name'])
                : collect(),
            'ward_id' => $locationIds['township_id']
                ? Ward::query()->where('township_id', $locationIds['township_id'])->orderBy('name')->get(['id', 'name'])
                : collect(),
        ];

        return view('admin.settings', [
            'setting' => $setting,
            'address' => $address,
            'countries' => Country::query()->orderBy('name')->get(['id', 'name']),
            'locationIds' => $locationIds,
            'locationOptions' => $locationOptions,
            'currencies' => ['USD', 'MMK', 'SGD', 'THB'],
            'timezones' => DateTimeZone::listIdentifiers(),
        ]);
    }

    public function save(UpdateAgencySettingRequest $request): RedirectResponse
    {
        $setting = $this->agencySettingService->get() ?? new AgencySetting(['id' => 1]);
        $this->authorize('update', $setting);

        $attributes = $request->validated();
        $profileImage = $attributes['profile_image'] ?? null;
        unset($attributes['profile_image']);
        $homeBackgroundImage = $attributes['home_background_image'] ?? null;
        unset($attributes['home_background_image']);

        $previousImagePath = $setting->profile_image_path;
        $newImagePath = null;
        $previousHomeBackgroundPath = $setting->home_background_image_path;
        $newHomeBackgroundPath = null;

        if ($profileImage instanceof UploadedFile) {
            $newImagePath = $profileImage->store('agency-profile', 'private');

            if (! is_string($newImagePath)) {
                throw new RuntimeException('Unable to store the agency profile image.');
            }

            $attributes['profile_image_path'] = $newImagePath;
        }

        if ($homeBackgroundImage instanceof UploadedFile) {
            $newHomeBackgroundPath = $homeBackgroundImage->store('agency-home-background', 'private');

            if (! is_string($newHomeBackgroundPath)) {
                throw new RuntimeException('Unable to store the home background image.');
            }

            $attributes['home_background_image_path'] = $newHomeBackgroundPath;
        }

        $disk = Storage::disk('private');

        try {
            $this->agencySettingService->update($attributes);
        } catch (Throwable $exception) {
            if ($newImagePath !== null && $disk->exists($newImagePath) && ! $disk->delete($newImagePath)) {
                throw new RuntimeException(
                    'Unable to clean up the agency profile image after settings could not be saved.',
                    0,
                    $exception
                );
            }
            if ($newHomeBackgroundPath !== null && $disk->exists($newHomeBackgroundPath) && ! $disk->delete($newHomeBackgroundPath)) {
                throw new RuntimeException(
                    'Unable to clean up the home background image after settings could not be saved.',
                    0,
                    $exception
                );
            }

            throw $exception;
        }

        if (
            $newImagePath !== null
            && $previousImagePath !== null
            && $previousImagePath !== $newImagePath
            && $disk->exists($previousImagePath)
            && ! $disk->delete($previousImagePath)
        ) {
            throw new RuntimeException('Unable to remove the previous agency profile image.');
        }

        if (
            $newHomeBackgroundPath !== null
            && $previousHomeBackgroundPath !== null
            && $previousHomeBackgroundPath !== $newHomeBackgroundPath
            && $disk->exists($previousHomeBackgroundPath)
            && ! $disk->delete($previousHomeBackgroundPath)
        ) {
            throw new RuntimeException('Unable to remove the previous home background image.');
        }

        return redirect()
            ->route('role.settings.edit', [
                'roleSlug' => request()->route('roleSlug'),
            ])
            ->with('success', 'System settings saved successfully.');
    }
}
