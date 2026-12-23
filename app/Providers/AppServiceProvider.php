<?php

namespace App\Providers;

use App\Contracts\ClientProfileInterface;
use App\Contracts\AgencySettingInterface;
use App\Contracts\AppNotificationInterface;
use App\Contracts\CommonTableInterface;
use App\Contracts\ContractInterface;
use App\Contracts\DealInterface;
use App\Contracts\MasterDataCategoryInterface;
use App\Contracts\MasterDataItemInterface;
use App\Contracts\MediaInterface;
use App\Contracts\messageInterface;
use App\Contracts\OrganizationInterface;
use App\Contracts\OwnerInterface;
use App\Contracts\permissionInterface;
use App\Contracts\PropertyListingInterface;
use App\Contracts\roleInterface;
use App\Contracts\UserInterface;
use App\Models\User;
use App\Repositories\AppNotificationRepository;
use App\Repositories\AppointmentRepository;
use App\Repositories\AgencySettingRepository;
use App\Repositories\ClientProfileRepository;
use App\Repositories\CommonTableRepository;
use App\Repositories\ContractRepository;
use App\Repositories\DealRepository;
use App\Repositories\MasterDataCategoryRepository;
use App\Repositories\MasterDataItemRepository;
use App\Repositories\MediaRepository;
use App\Repositories\messageRepository;
use App\Repositories\OrganizationRepository;
use App\Repositories\OwnerRepository;
use App\Repositories\permissionRepository;
use App\Repositories\PropertyListingRepository;
use App\Repositories\Interfaces\AppointmentRepositoryInterface;
use App\Repositories\UserRepository;
use App\Repositories\roleRepository;
use App\Services\AgencySettingService;
use App\Services\AppointmentService;
use App\Services\configFiles;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Symfony\Component\Mime\Address;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(roleInterface::class, roleRepository::class);
        $this->app->bind(permissionInterface::class, permissionRepository::class);
        $this->app->bind(UserInterface::class, UserRepository::class);
        $this->app->bind(AppointmentRepositoryInterface::class, AppointmentRepository::class);
        $this->app->bind(messageInterface::class, messageRepository::class);
        $this->app->bind(OrganizationInterface::class, OrganizationRepository::class);
        $this->app->bind(OwnerInterface::class, OwnerRepository::class);
        $this->app->bind(PropertyListingInterface::class, PropertyListingRepository::class);
        $this->app->bind(ClientProfileInterface::class, ClientProfileRepository::class);
        $this->app->bind(CommonTableInterface::class, CommonTableRepository::class);
        $this->app->bind(ContractInterface::class, ContractRepository::class);
        $this->app->bind(DealInterface::class, DealRepository::class);
        $this->app->bind(MasterDataCategoryInterface::class, MasterDataCategoryRepository::class);
        $this->app->bind(MasterDataItemInterface::class, MasterDataItemRepository::class);
        $this->app->bind(MediaInterface::class, MediaRepository::class);
        $this->app->bind(AgencySettingInterface::class, AgencySettingRepository::class);
        $this->app->bind(AppNotificationInterface::class, AppNotificationRepository::class);
        $this->app->bind(configFiles::class);
    }

    public function boot(): void
    {
        require_once app_path('Support/helpers.php');

        View::composer([
            'components.public-navigation',
            'home',
            'components.admin.sidebar',
            'components.agent.sidebar',
            'admin.inquiry_management',
            'admin.user_management',
            'admin.property_management',
            'admin.admin_profile',
            'admin.admin_dashboard',
            'admin.admin_add_property_page',
            'customer.properties.index',
            'customer.properties.show',
            'customer.appointments.show',
            'layouts.app',
            'layouts.guest',
            'layouts.navigation',
            'layouts.public',
        ], function (\Illuminate\View\View $view): void {
            $request = request();
            $attribute = '_public_agency_setting';
            $agencySettingService = app(AgencySettingService::class);

            if (! $request->attributes->has($attribute)) {
                $request->attributes->set($attribute, $agencySettingService->get());
            }

            $setting = $request->attributes->get($attribute);
            $agencyName = $agencySettingService->resolveAgencyName($setting);

            $view->with([
                'agencySetting' => $setting,
                'agencyName' => $agencyName,
                'documentTitleBrand' => $agencyName,
            ]);
        });

        View::composer('components.agent.sidebar', function (\Illuminate\View\View $view): void {
            $request = request();
            $user = $request->user();
            $activeRole = $request->attributes->get('activeRole');
            $rescheduleRequestCount = 0;

            if ($user instanceof User && ($activeRole->name ?? null) === 'Agent') {
                $rescheduleRequestCount = app(AppointmentService::class)
                    ->getAgentPendingCustomerRescheduleRequestCount($user);
            }

            $view->with('rescheduleRequestCount', $rescheduleRequestCount);
        });

        Event::listen(MessageSending::class, function (MessageSending $event): void {
            $agencyName = trim((string) (app(AgencySettingService::class)->get()?->agency_name ?? ''));
            $senderName = $agencyName !== ''
                ? $agencyName
                : (string) config('mail.from.name', '');
            $fromAddresses = $event->message->getFrom();

            if ($fromAddresses === []) {
                $fromAddress = (string) config('mail.from.address', '');

                if ($fromAddress === '') {
                    return;
                }

                $fromAddresses = [new Address($fromAddress)];
            }

            $event->message->from(...array_map(
                static fn (Address $address): Address => new Address($address->getAddress(), $senderName),
                $fromAddresses
            ));
        });
    }
}
