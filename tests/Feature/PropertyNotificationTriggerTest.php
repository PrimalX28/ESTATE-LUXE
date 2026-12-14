<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\AppNotification;
use App\Models\Country;
use App\Models\District;
use App\Models\Property;
use App\Models\PropertyAssignment;
use App\Models\PropertyCategory;
use App\Models\PropertyListing;
use App\Models\PropertyOwner;
use App\Models\Role;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\Ward;
use App\Services\AppNotificationService;
use App\Services\PropertyListingService;
use App\Services\PropertyService;
use App\Support\CustomerRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class PropertyNotificationTriggerTest extends TestCase
{
    use RefreshDatabase;

    public function test_agent_creation_notifies_active_admins_and_admin_creation_does_not(): void
    {
        $admin = $this->makeUser('Active Property Admin', ['Admin']);
        $inactiveAdmin = $this->makeUser('Inactive Property Admin', ['Admin'], false);
        $agent = $this->makeUser('Submitting Property Agent', ['Agent']);

        $this->actAsRole($agent, 'Agent');
        $property = app(PropertyService::class)->create($this->payload());

        $this->assertSame('pending', $property->approval_status);
        $this->assertNotificationRecipients('property.submitted_for_approval', [$admin->id]);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'property.submitted_for_approval',
            'user_id' => $inactiveAdmin->id,
        ]);

        AppNotification::query()->delete();
        $adminActor = $this->makeUser('Creating Property Admin', ['Admin']);
        $this->actAsRole($adminActor, 'Admin');
        app(PropertyService::class)->create($this->payload());

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_meaningful_agent_update_notifies_admin_but_noop_and_unrelated_updates_do_not(): void
    {
        $admin = $this->makeUser('Update Property Admin', ['Admin']);
        $agent = $this->makeUser('Update Property Agent', ['Agent']);
        $property = $this->createProperty($agent, 'approved');

        $this->actAsRole($agent, 'Agent');
        app(PropertyService::class)->update($property->id, [
            'title' => 'Changed Property Title',
        ]);

        $this->assertSame('pending', $property->fresh()->approval_status);
        $this->assertNotificationRecipients('property.submitted_for_approval', [$admin->id]);

        AppNotification::query()->delete();
        $property->update(['approval_status' => 'approved']);
        app(PropertyService::class)->update($property->id, [
            'garage_spaces' => $property->garage_spaces,
        ]);

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_first_assignment_reassignment_same_agent_and_unassignment_notifications(): void
    {
        $admin = $this->makeUser('Assignment Property Admin', ['Admin']);
        $firstAgent = $this->makeUser('First Property Agent', ['Agent']);
        $secondAgent = $this->makeUser('Second Property Agent', ['Agent']);
        $property = $this->createProperty($admin, 'approved');

        $this->actAsRole($admin, 'Admin');
        app(PropertyService::class)->assignAgent($property->id, $firstAgent->id);
        $this->assertNotificationRecipients('property.assigned', [$firstAgent->id]);

        AppNotification::query()->delete();
        app(PropertyService::class)->assignAgent($property->id, $secondAgent->id);
        $this->assertNotificationRecipients('property.reassigned', [$secondAgent->id]);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'property.reassigned',
            'user_id' => $firstAgent->id,
        ]);

        AppNotification::query()->delete();
        app(PropertyService::class)->assignAgent($property->id, $secondAgent->id);
        $this->assertDatabaseCount('notifications', 0);

        app(PropertyService::class)->unassignAgent($property->id);
        $this->assertNotificationRecipients('property.unassigned', [$secondAgent->id]);
        $notification = AppNotification::query()
            ->where('type', 'property.unassigned')
            ->where('user_id', $secondAgent->id)
            ->firstOrFail();
        $this->assertSame('Property unassigned', $notification->title);
        $this->assertSame(
            'You are no longer assigned to this Property.',
            $notification->message
        );
        $this->assertSame([
            'property_id' => (int) $property->id,
            'former_agent_id' => (int) $secondAgent->id,
        ], $notification->data);

        AppNotification::query()->delete();
        app(PropertyService::class)->unassignAgent($property->id);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_unassignment_notification_failure_rolls_back_the_assignment(): void
    {
        $admin = $this->makeUser('Failing Unassignment Admin', ['Admin']);
        $agent = $this->makeUser('Failing Unassignment Agent', ['Agent']);
        $property = $this->createProperty($admin, 'approved');
        $assignment = PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);
        $notificationService = Mockery::mock(AppNotificationService::class);
        $notificationService->shouldReceive('createForRecipient')
            ->once()
            ->andThrow(new RuntimeException('Notification write failed'));
        $this->app->instance(AppNotificationService::class, $notificationService);

        $this->actAsRole($admin, 'Admin');

        try {
            app(PropertyService::class)->unassignAgent($property->id);
            $this->fail('Notification failure did not propagate.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Notification write failed', $exception->getMessage());
        }

        $this->assertNull($assignment->fresh()->unassigned_at);
    }

    public function test_approval_and_rejection_transitions_notify_once_and_exclude_actor(): void
    {
        $admin = $this->makeUser('Review Property Admin', ['Admin']);
        $agent = $this->makeUser('Review Property Agent', ['Agent']);
        $property = $this->createProperty($admin, 'pending');
        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        $this->actAsRole($admin, 'Admin');
        app(PropertyService::class)->approveProperty($property->id);
        $this->assertSame('approved', $property->fresh()->approval_status);
        $this->assertDatabaseHas('property_approval_history', [
            'property_id' => $property->id,
            'reviewed_by' => $admin->id,
            'previous_status' => 'pending',
            'new_status' => 'approved',
        ]);
        $this->assertNotificationRecipients('property.approved', [$agent->id]);

        app(PropertyService::class)->approveProperty($property->id);
        $this->assertDatabaseCount('notifications', 1);

        AppNotification::query()->delete();
        app(PropertyService::class)->rejectProperty($property->id, 'Incomplete records.');
        $this->assertSame('rejected', $property->fresh()->approval_status);
        $this->assertDatabaseHas('property_approval_history', [
            'property_id' => $property->id,
            'reviewed_by' => $admin->id,
            'previous_status' => 'approved',
            'new_status' => 'rejected',
            'remarks' => 'Incomplete records.',
        ]);
        $this->assertNotificationRecipients('property.rejected', [$agent->id]);

        app(PropertyService::class)->rejectProperty($property->id, 'Incomplete again.');
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_listing_status_change_notifies_creator_and_agent_but_noop_does_not(): void
    {
        $admin = $this->makeUser('Listing Property Admin', ['Admin']);
        $agent = $this->makeUser('Listing Property Agent', ['Agent']);
        $property = $this->createProperty($admin, 'approved');
        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);
        $listing = $property->listings()->firstOrFail();

        $this->actAsRole($agent, 'Agent');
        app(PropertyListingService::class)->updateForProperty(
            $property->id,
            $listing->id,
            ['listing_status' => 'sold']
        );
        $listing->refresh();
        $this->assertSame('sold', $listing->listing_status);
        $this->assertNotificationRecipients('property.listing_status_changed', [$admin->id]);

        AppNotification::query()->delete();
        app(PropertyListingService::class)->updateForProperty(
            $property->id,
            $listing->id,
            ['listing_status' => 'sold']
        );
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_soft_delete_notifies_creator_and_current_agent_and_rolls_back_on_notification_failure(): void
    {
        $admin = $this->makeUser('Delete Property Admin', ['Admin']);
        $agent = $this->makeUser('Delete Property Agent', ['Agent']);
        $property = $this->createProperty($admin, 'approved');
        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        $this->actAsRole($admin, 'Admin');
        app(PropertyService::class)->delete($property->id);
        $this->assertSoftDeleted('properties', ['id' => $property->id]);
        $this->assertNotificationRecipients('property.deleted', [$agent->id]);

        $propertyTwo = $this->createProperty($admin, 'approved');
        PropertyAssignment::create([
            'property_id' => $propertyTwo->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);
        $notificationCount = AppNotification::query()
            ->where('type', 'property.deleted')
            ->count();
        $this->failNotificationWrites();

        try {
            app(PropertyService::class)->delete($propertyTwo->id);
            $this->fail('Notification failure should roll back property deletion.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Force Property notification rollback.', $exception->getMessage());
        }

        $this->assertNotSoftDeleted('properties', ['id' => $propertyTwo->id]);
        $this->assertSame(
            $notificationCount,
            AppNotification::query()->where('type', 'property.deleted')->count()
        );
    }

    public function test_duplicate_creator_agent_is_notified_once_and_inactive_recipient_is_skipped(): void
    {
        $agent = $this->makeUser('Same Creator Agent', ['Agent']);
        $inactiveAgent = $this->makeUser('Inactive Listing Agent', ['Agent'], false);
        $property = $this->createProperty($agent, 'pending');
        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => $agent->id,
            'assigned_at' => now(),
        ]);

        $this->actAsRole($this->makeUser('Duplicate Admin', ['Admin']), 'Admin');
        app(PropertyService::class)->approveProperty($property->id);
        $this->assertNotificationRecipients('property.approved', [$agent->id]);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'property.approved',
            'user_id' => $inactiveAgent->id,
        ]);
    }

    public function test_approval_notification_failure_rolls_back_state_and_history(): void
    {
        $admin = $this->makeUser('Rollback Property Admin', ['Admin']);
        $agent = $this->makeUser('Rollback Property Agent', ['Agent']);
        $property = $this->createProperty($admin, 'pending');
        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);
        $this->actAsRole($admin, 'Admin');
        $this->failNotificationWrites();

        try {
            app(PropertyService::class)->approveProperty($property->id);
            $this->fail('Notification failure should roll back approval.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Force Property notification rollback.', $exception->getMessage());
        }

        $this->assertSame('pending', $property->fresh()->approval_status);
        $this->assertDatabaseCount('property_approval_history', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    private function payload(): array
    {
        $suffix = Str::lower(Str::random(8));
        $category = PropertyCategory::create([
            'name' => 'Property Notification '.$suffix,
            'slug' => 'property-notification-'.$suffix,
            'is_active' => true,
        ]);
        $owner = PropertyOwner::create(['name' => 'Notification Owner '.$suffix]);

        return [
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'title' => 'Property Notification '.$suffix,
            'description' => 'Property notification test.',
            'area' => 100,
            'area_unit' => 'sqm',
            'bedrooms' => 3,
            'bathrooms' => 2,
            'garage_spaces' => 1,
            'address_id' => $this->createAddress($suffix)->id,
            'purpose' => 'sale',
            'price' => 250000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ];
    }

    private function createProperty(User $creator, string $approvalStatus): Property
    {
        $payload = $this->payload();
        $suffix = Str::lower(Str::random(8));

        $property = Property::create([
            'category_id' => $payload['category_id'],
            'owner_id' => $payload['owner_id'],
            'created_by' => $creator->id,
            'property_code' => 'NOTIFY-'.$suffix,
            'title' => 'Notification Property '.$suffix,
            'slug' => 'notification-property-'.$suffix,
            'description' => 'Property notification test.',
            'garage_spaces' => 1,
            'address_id' => $payload['address_id'],
            'approval_status' => $approvalStatus,
            'reviewed_at' => $approvalStatus === 'approved' ? now() : null,
        ]);
        $property->listings()->create([
            'purpose' => 'sale',
            'price' => 250000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);
        return $property;
    }

    private function createAddress(string $suffix): Address
    {
        $country = Country::create(['name' => 'Notification Country '.$suffix]);
        $state = State::create([
            'country_id' => $country->id,
            'name' => 'Notification State '.$suffix,
        ]);
        $district = District::create([
            'state_region_id' => $state->id,
            'name' => 'Notification District '.$suffix,
        ]);
        $township = Township::create([
            'district_id' => $district->id,
            'name' => 'Notification Township '.$suffix,
        ]);
        $ward = Ward::create([
            'township_id' => $township->id,
            'name' => 'Notification Ward '.$suffix,
        ]);
        return Address::create([
            'ward_id' => $ward->id,
            'address_line' => 'Notification Avenue '.$suffix,
        ]);
    }

    private function makeUser(string $name, array $roles, bool $active = true): User
    {
        $user = User::factory()->create(['name' => $name]);
        $user->forceFill(['is_active' => $active])->save();
        foreach ($roles as $roleName) {
            $role = Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
            $user->assignRole($role);
        }
        return $user;
    }

    private function actAsRole(User $user, string $roleName): void
    {
        $role = $user->roles()
            ->where('name', $roleName)
            ->where('guard_name', 'web')
            ->firstOrFail();
        $this->actingAs($user)->withSession(['active_role_id' => $role->id]);
    }

    private function failNotificationWrites(): void
    {
        Event::listen('eloquent.creating: '.AppNotification::class, static function (): void {
            throw new RuntimeException('Force Property notification rollback.');
        });
    }

    private function assertNotificationRecipients(string $type, array $recipientIds): void
    {
        $actual = AppNotification::query()
            ->where('type', $type)
            ->pluck('user_id')
            ->map(fn ($id): int => (int) $id)
            ->sort()
            ->values()
            ->all();
        sort($recipientIds);
        $this->assertSame($recipientIds, $actual);
    }
}
