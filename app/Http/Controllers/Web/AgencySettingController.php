<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAgencySettingRequest;
use App\Models\Address;
use App\Models\AgencySetting;
use App\Services\AgencySettingService;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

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
            'agency_name' => config('app.name', 'ESTATE LUXE'),
            'currency' => 'MMK',
            'timezone' => 'Asia/Yangon',
        ]);

        $addresses = Address::query()
            ->with(['ward.township.district.stateRegion.country'])
            ->whereNotNull('ward_id')
            ->orderBy('address_line')
            ->get();

        return view('admin.settings', [
            'setting' => $setting,
            'addresses' => $addresses,
            'currencies' => ['USD', 'MMK', 'SGD', 'THB'],
            'timezones' => DateTimeZone::listIdentifiers(),
        ]);
    }

    public function save(UpdateAgencySettingRequest $request): RedirectResponse
    {
        $setting = $this->agencySettingService->get() ?? new AgencySetting(['id' => 1]);
        $this->authorize('update', $setting);

        $this->agencySettingService->update($request->validated());

        return redirect()
            ->route('role.settings.edit', [
                'roleSlug' => request()->route('roleSlug'),
            ])
            ->with('success', 'System settings saved successfully.');
    }
}
