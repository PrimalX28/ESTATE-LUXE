<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\AppNotification;
use App\Models\AuditLog;
use App\Models\Country;
use App\Models\District;
use App\Models\Inquiry;
use App\Models\InquiryAssignment;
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
use App\Services\InquiryService;
use App\Support\CustomerRole;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class InquiryNotificationTriggerTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_inquiry_for_an_unassigned_property_notifies_all_active_admin_users(): void
    {
        $adminOne = $this->makeUser('Admin One', ['Admin']);
        $adminTwo = $this->makeUser('Admin Two', ['Admin']);
        $customer = $this->makeUser('Inquiry Customer', [CustomerRole::NAME]);
        $property = $this->createAvailableProperty();

        $this->actAsRole($customer, CustomerRole::NAME);
        $inquiry = app(InquiryService::class)->createForCustomer(
            $property,
            (int) $property->listings()->value('id'),
            'Property question',
            'Please provide more information.'
        );

        $notifications = AppNotification::query()
            ->where('type', 'inquiry.created')
            ->get();

        $this->assertCount(2, $notifications);
        $this->assertEqualsCanonicalizing(
            [$adminOne->id, $adminTwo->id],
            $notifications->pluck('user_id')->all()
        );
        $this->assertSame(['inquiry_id' => $inquiry->id], $notifications->first()->data);
        $this->assertSame($customer->id, $inquiry->customer_id);
        $this->assertDatabaseCount('inquiry_assignments', 0);

        $auditLog = AuditLog::query()
            ->where('auditable_type', $inquiry->getMorphClass())
            ->where('auditable_id', $inquiry->getKey())
            ->where('action', 'inquiry.created')
            ->firstOrFail();
        $this->assertSame($customer->getKey(), $auditLog->user_id);
        $this->assertNull($auditLog->old_values);
        $this->assertSame('new', $auditLog->new_values['status']);
        $this->assertNull($auditLog->new_values['assigned_agent_id']);
    }

    public function test_new_inquiry_is_assigned_to_the_property_agent_without_notifying_admins(): void
    {
        $admin = $this->makeUser('Property Assignment Admin', ['Admin']);
        $agent = $this->makeUser('Property Assignment Agent', ['Agent']);
        $customer = $this->makeUser('Property Assignment Customer', [CustomerRole::NAME]);
        $property = $this->createAvailableProperty();
        $this->assignPropertyAgent($property, $agent, $admin);

        $this->actAsRole($customer, CustomerRole::NAME);
        $inquiry = app(InquiryService::class)->createForCustomer(
            $property,
            (int) $property->listings()->value('id'),
            'Property question',
            'Please provide more information.'
        );

        $assignment = InquiryAssignment::query()
            ->where('inquiry_id', $inquiry->id)
            ->whereNull('unassigned_at')
            ->firstOrFail();
        $notification = AppNotification::query()
            ->where('type', 'inquiry.assigned')
            ->firstOrFail();

        $this->assertSame($agent->id, $assignment->agent_id);
        $this->assertSame($admin->id, $assignment->assigned_by);
        $this->assertSame($agent->id, $notification->user_id);
        $this->assertSame([
            'inquiry_id' => $inquiry->id,
            'assignment_id' => $assignment->id,
        ], $notification->data);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $admin->id,
            'type' => 'inquiry.created',
        ]);
        $this->assertDatabaseCount('notifications', 1);

        $auditLog = AuditLog::query()
            ->where('auditable_type', $inquiry->getMorphClass())
            ->where('auditable_id', $inquiry->getKey())
            ->firstOrFail();
        $this->assertSame('inquiry.created', $auditLog->action);
        $this->assertSame('new', $auditLog->new_values['status']);
        $this->assertSame($agent->id, $auditLog->new_values['assigned_agent_id']);
        $this->assertSame(1, AuditLog::query()
            ->where('auditable_type', $inquiry->getMorphClass())
            ->where('auditable_id', $inquiry->getKey())
            ->count());
    }

    public function test_inactive_property_agent_leaves_new_inquiry_unassigned_and_notifies_admins(): void
    {
        $admin = $this->makeUser('Inactive Property Agent Admin', ['Admin']);
        $inactiveAgent = $this->makeUser('Inactive Property Agent', ['Agent'], false);
        $customer = $this->makeUser('Inactive Property Agent Customer', [CustomerRole::NAME]);
        $property = $this->createAvailableProperty();
        $this->assignPropertyAgent($property, $inactiveAgent, $admin);

        $this->actAsRole($customer, CustomerRole::NAME);
        $inquiry = app(InquiryService::class)->createForCustomer(
            $property,
            (int) $property->listings()->value('id'),
            null,
            'Please contact me about this property.'
        );

        $this->assertDatabaseMissing('inquiry_assignments', [
            'inquiry_id' => $inquiry->id,
            'unassigned_at' => null,
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'type' => 'inquiry.created',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $inactiveAgent->id,
            'type' => 'inquiry.assigned',
        ]);
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_each_customer_inquiry_for_a_property_is_assigned_to_its_property_agent(): void
    {
        $admin = $this->makeUser('Shared Property Admin', ['Admin']);
        $agent = $this->makeUser('Shared Property Agent', ['Agent']);
        $firstCustomer = $this->makeUser('First Property Customer', [CustomerRole::NAME]);
        $secondCustomer = $this->makeUser('Second Property Customer', [CustomerRole::NAME]);
        $property = $this->createAvailableProperty();
        $this->assignPropertyAgent($property, $agent, $admin);
        $service = app(InquiryService::class);

        $this->actAsRole($firstCustomer, CustomerRole::NAME);
        $firstInquiry = $service->createForCustomer(
            $property,
            (int) $property->listings()->value('id'),
            'First question',
            'Please provide more information.'
        );

        $this->actAsRole($secondCustomer, CustomerRole::NAME);
        $secondInquiry = $service->createForCustomer(
            $property,
            (int) $property->listings()->value('id'),
            'Second question',
            'I would like to know more.'
        );

        $assignments = InquiryAssignment::query()
            ->whereIn('inquiry_id', [$firstInquiry->id, $secondInquiry->id])
            ->whereNull('unassigned_at')
            ->get();

        $this->assertCount(2, $assignments);
        $this->assertEqualsCanonicalizing(
            [$agent->id, $agent->id],
            $assignments->pluck('agent_id')->all()
        );
        $this->assertSame($firstCustomer->id, $firstInquiry->customer_id);
        $this->assertSame($secondCustomer->id, $secondInquiry->customer_id);
        $this->assertSame(
            2,
            AppNotification::query()->where('type', 'inquiry.assigned')->count()
        );
        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $admin->id,
            'type' => 'inquiry.created',
        ]);
    }

    public function test_new_inquiry_does_not_notify_inactive_admin_users(): void
    {
        $activeAdmin = $this->makeUser('Active Inquiry Admin', ['Admin']);
        $inactiveAdmin = $this->makeUser('Inactive Inquiry Admin', ['Admin'], false);
        $customer = $this->makeUser('Inactive Admin Test Customer', [CustomerRole::NAME]);
        $property = $this->createAvailableProperty();

        $this->actAsRole($customer, CustomerRole::NAME);
        app(InquiryService::class)->createForCustomer(
            $property,
            (int) $property->listings()->value('id'),
            null,
            'Please contact me about this property.'
        );

        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $activeAdmin->id,
            'type' => 'inquiry.created',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $inactiveAdmin->id,
            'type' => 'inquiry.created',
        ]);
    }

    public function test_new_assignment_notifies_the_persisted_active_agent(): void
    {
        $admin = $this->makeUser('Assignment Admin', ['Admin']);
        $agent = $this->makeUser('New Inquiry Agent', ['Agent']);
        $customer = $this->makeUser('Assignment Customer', [CustomerRole::NAME]);
        $inquiry = $this->createInquiry($customer);

        $this->actAsRole($admin, 'Admin');
        app(InquiryService::class)->assignAgent($inquiry->id, $agent->id);

        $assignment = InquiryAssignment::query()
            ->where('inquiry_id', $inquiry->id)
            ->whereNull('unassigned_at')
            ->firstOrFail();
        $notification = AppNotification::query()->where('type', 'inquiry.assigned')->firstOrFail();

        $this->assertSame($agent->id, $notification->user_id);
        $this->assertSame([
            'inquiry_id' => $inquiry->id,
            'assignment_id' => $assignment->id,
        ], $notification->data);
    }

    public function test_reassignment_notifies_only_the_new_active_agent(): void
    {
        $admin = $this->makeUser('Reassignment Admin', ['Admin']);
        $previousAgent = $this->makeUser('Previous Inquiry Agent', ['Agent']);
        $newAgent = $this->makeUser('Newly Assigned Inquiry Agent', ['Agent']);
        $customer = $this->makeUser('Reassignment Customer', [CustomerRole::NAME]);
        $inquiry = $this->createInquiry($customer);
        $previousAssignment = $this->createAssignment($inquiry, $previousAgent, $admin);

        $this->actAsRole($admin, 'Admin');
        app(InquiryService::class)->assignAgent($inquiry->id, $newAgent->id);

        $this->assertNotNull($previousAssignment->fresh()->unassigned_at);
        $this->assertDatabaseHas('inquiry_assignments', [
            'inquiry_id' => $inquiry->id,
            'agent_id' => $newAgent->id,
            'unassigned_at' => null,
        ]);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $newAgent->id,
            'type' => 'inquiry.assigned',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $previousAgent->id,
            'type' => 'inquiry.assigned',
        ]);
        $auditLog = AuditLog::query()
            ->where('auditable_type', $inquiry->getMorphClass())
            ->where('auditable_id', $inquiry->getKey())
            ->where('action', 'inquiry.reassigned')
            ->firstOrFail();
        $this->assertSame($previousAgent->id, $auditLog->old_values['assigned_agent_id']);
        $this->assertSame($newAgent->id, $auditLog->new_values['assigned_agent_id']);
    }

    public function test_assigning_the_current_agent_again_does_not_create_a_duplicate_notification(): void
    {
        $admin = $this->makeUser('No-op Assignment Admin', ['Admin']);
        $agent = $this->makeUser('Current Inquiry Agent', ['Agent']);
        $customer = $this->makeUser('No-op Assignment Customer', [CustomerRole::NAME]);
        $inquiry = $this->createInquiry($customer);
        $this->actAsRole($admin, 'Admin');
        $service = app(InquiryService::class);

        $service->assignAgent($inquiry->id, $agent->id);
        $service->assignAgent($inquiry->id, $agent->id);

        $this->assertDatabaseCount('inquiry_assignments', 1);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertSame(1, AuditLog::query()
            ->where('auditable_type', $inquiry->getMorphClass())
            ->where('auditable_id', $inquiry->getKey())
            ->where('action', 'inquiry.assigned')
            ->count());
    }

    public function test_unassigning_an_inquiry_records_the_agent_transition_once(): void
    {
        $admin = $this->makeUser('Unassign Inquiry Admin', ['Admin']);
        $agent = $this->makeUser('Unassign Inquiry Agent', ['Agent']);
        $customer = $this->makeUser('Unassign Inquiry Customer', [CustomerRole::NAME]);
        $inquiry = $this->createInquiry($customer);
        $this->createAssignment($inquiry, $agent, $admin);
        $this->actAsRole($admin, 'Admin');

        $service = app(InquiryService::class);
        $service->unassignAgent($inquiry->id);

        $auditLog = AuditLog::query()
            ->where('auditable_type', $inquiry->getMorphClass())
            ->where('auditable_id', $inquiry->getKey())
            ->where('action', 'inquiry.unassigned')
            ->firstOrFail();
        $this->assertSame($admin->getKey(), $auditLog->user_id);
        $this->assertSame($agent->getKey(), $auditLog->old_values['assigned_agent_id']);
        $this->assertNull($auditLog->new_values['assigned_agent_id']);

        $service->unassignAgent($inquiry->id);
        $this->assertSame(1, AuditLog::query()
            ->where('auditable_type', $inquiry->getMorphClass())
            ->where('auditable_id', $inquiry->getKey())
            ->where('action', 'inquiry.unassigned')
            ->count());
    }

    public function test_failed_inquiry_assignment_and_status_change_do_not_create_audit_records(): void
    {
        $admin = $this->makeUser('Failed Inquiry Admin', ['Admin']);
        $this->makeUser('Failed Inquiry Agent', ['Agent']);
        $customer = $this->makeUser('Failed Inquiry Customer', [CustomerRole::NAME]);
        $inquiry = $this->createInquiry($customer);
        $this->actAsRole($admin, 'Admin');
        $service = app(InquiryService::class);

        try {
            $service->assignAgent($inquiry->id, $customer->id);
            $this->fail('A customer must not be assignable as an agent.');
        } catch (ModelNotFoundException) {
            $this->assertDatabaseCount('audit_logs', 0);
        }

        try {
            $service->updateStatus($inquiry->id, 'not-a-valid-status');
            $this->fail('An invalid inquiry status must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertDatabaseCount('inquiry_status_history', 0);
    }

    public function test_status_change_notifies_the_customer_and_current_agent_except_the_actor(): void
    {
        $admin = $this->makeUser('Status Change Admin', ['Admin']);
        $agent = $this->makeUser('Status Change Agent', ['Agent']);
        $customer = $this->makeUser('Status Change Customer', [CustomerRole::NAME]);
        $inquiry = $this->createInquiry($customer);
        $this->createAssignment($inquiry, $agent, $admin);

        $this->actAsRole($admin, 'Admin');
        $service = app(InquiryService::class);
        $service->updateStatus($inquiry->id, 'in_progress');

        $this->actAsRole($agent, 'Agent');
        $service->updateStatus($inquiry->id, 'waiting_for_customer');

        $notifications = AppNotification::query()
            ->where('type', 'inquiry.status_changed')
            ->get();

        $this->assertCount(3, $notifications);
        $this->assertEqualsCanonicalizing(
            [$customer->id, $agent->id, $customer->id],
            $notifications->pluck('user_id')->all()
        );
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $admin->id,
            'type' => 'inquiry.status_changed',
        ]);
        $agentTriggeredNotification = $notifications->first(
            fn (AppNotification $notification): bool => $notification->data['status'] === 'waiting_for_customer'
        );
        $this->assertNotNull($agentTriggeredNotification);
        $this->assertSame($customer->id, $agentTriggeredNotification->user_id);

        $auditLogs = AuditLog::query()
            ->where('auditable_type', $inquiry->getMorphClass())
            ->where('auditable_id', $inquiry->getKey())
            ->where('action', 'inquiry.status_changed')
            ->orderBy('id')
            ->get();
        $this->assertCount(2, $auditLogs);
        $this->assertSame($admin->id, $auditLogs[0]->user_id);
        $this->assertSame('new', $auditLogs[0]->old_values['status']);
        $this->assertSame('in_progress', $auditLogs[0]->new_values['status']);
        $this->assertSame($agent->id, $auditLogs[1]->user_id);
        $this->assertSame('in_progress', $auditLogs[1]->old_values['status']);
        $this->assertSame('waiting_for_customer', $auditLogs[1]->new_values['status']);
        $this->assertDatabaseHas('inquiry_status_history', [
            'inquiry_id' => $inquiry->id,
            'changed_by' => $admin->id,
            'previous_status' => 'new',
            'new_status' => 'in_progress',
        ]);
    }

    public function test_unchanged_status_creates_no_notification_or_status_history(): void
    {
        $admin = $this->makeUser('Unchanged Status Admin', ['Admin']);
        $customer = $this->makeUser('Unchanged Status Customer', [CustomerRole::NAME]);
        $inquiry = $this->createInquiry($customer);

        $this->actAsRole($admin, 'Admin');
        app(InquiryService::class)->updateStatus($inquiry->id, 'new');

        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('inquiry_status_history', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_status_change_without_an_assigned_agent_notifies_the_customer(): void
    {
        $admin = $this->makeUser('Unassigned Status Admin', ['Admin']);
        $customer = $this->makeUser('Unassigned Status Customer', [CustomerRole::NAME]);
        $inquiry = $this->createInquiry($customer);

        $this->actAsRole($admin, 'Admin');
        app(InquiryService::class)->updateStatus($inquiry->id, 'waiting_for_customer');

        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'type' => 'inquiry.status_changed',
        ]);
        $auditLog = AuditLog::query()
            ->where('auditable_type', $inquiry->getMorphClass())
            ->where('auditable_id', $inquiry->getKey())
            ->where('action', 'inquiry.status_changed')
            ->firstOrFail();
        $this->assertSame('new', $auditLog->old_values['status']);
        $this->assertSame('waiting_for_customer', $auditLog->new_values['status']);
    }

    public function test_inquiry_and_notification_inserts_roll_back_with_the_surrounding_transaction(): void
    {
        $admin = $this->makeUser('Rollback Inquiry Admin', ['Admin']);
        $customer = $this->makeUser('Rollback Inquiry Customer', [CustomerRole::NAME]);
        $property = $this->createAvailableProperty();
        $this->actAsRole($customer, CustomerRole::NAME);

        try {
            DB::transaction(function () use ($property, $admin): void {
                $inquiry = app(InquiryService::class)->createForCustomer(
                    $property,
                    (int) $property->listings()->value('id'),
                    'Will be rolled back',
                    'This inquiry and its notifications must not persist.'
                );

                $this->assertDatabaseHas('notifications', [
                    'user_id' => $admin->id,
                    'type' => 'inquiry.created',
                ]);
                $this->assertDatabaseHas('inquiries', ['id' => $inquiry->id]);

                throw new RuntimeException('Force the surrounding transaction to roll back.');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Force the surrounding transaction to roll back.',
                $exception->getMessage()
            );
        }

        $this->assertDatabaseCount('inquiries', 0);
        $this->assertDatabaseCount('inquiry_messages', 0);
        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    private function actAsRole(User $user, string $roleName): void
    {
        $role = $this->role($roleName);
        $this->actingAs($user)->withSession(['active_role_id' => $role->id]);
        request()->attributes->remove('activeRole');
        request()->attributes->remove('availableRoles');
    }

    private function makeUser(string $name, array $roleNames, bool $isActive = true): User
    {
        $user = User::factory()->create(['name' => $name]);
        $user->forceFill(['is_active' => $isActive])->save();

        foreach ($roleNames as $roleName) {
            $user->assignRole($this->role($roleName));
        }

        return $user;
    }

    private function role(string $name): Role
    {
        return Role::query()->firstOrCreate([
            'name' => $name,
            'guard_name' => 'web',
        ]);
    }

    private function createInquiry(User $customer): Inquiry
    {
        $property = $this->createAvailableProperty();
        $listing = $property->listings()->firstOrFail();

        return Inquiry::query()->create([
            'property_listing_id' => $listing->id,
            'customer_id' => $customer->id,
            'subject' => 'Test inquiry',
            'status' => 'new',
            'source' => 'notification-test',
        ]);
    }

    private function createAssignment(Inquiry $inquiry, User $agent, User $admin): InquiryAssignment
    {
        return InquiryAssignment::query()->create([
            'inquiry_id' => $inquiry->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ]);
    }

    private function assignPropertyAgent(Property $property, User $agent, User $admin): PropertyAssignment
    {
        return PropertyAssignment::query()->create([
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ]);
    }

    private function createAvailableProperty(): Property
    {
        $suffix = Str::lower(Str::random(8));
        $category = PropertyCategory::query()->create([
            'name' => 'Notification Residence '.$suffix,
            'slug' => 'notification-residence-'.$suffix,
            'is_active' => true,
        ]);
        $owner = PropertyOwner::query()->create(['name' => 'Notification Owner '.$suffix]);
        $creator = User::factory()->create();

        $property = Property::query()->create([
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'created_by' => $creator->id,
            'property_code' => 'NTF-'.strtoupper($suffix),
            'title' => 'Notification Residence '.$suffix,
            'slug' => 'notification-residence-'.$suffix,
            'description' => 'A property used for inquiry notification tests.',
            'bedrooms' => 2,
            'bathrooms' => 1,
            'garage_spaces' => 0,
            'address_id' => $this->createAddress($suffix)->id,
            'approval_status' => 'approved',
            'reviewed_at' => now(),
        ]);

        PropertyListing::query()->create([
            'property_id' => $property->id,
            'purpose' => 'sale',
            'price' => 150000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);

        return $property;
    }

    private function createAddress(string $suffix): Address
    {
        $country = Country::query()->create(['name' => 'Notification Country '.$suffix]);
        $state = State::query()->create([
            'country_id' => $country->id,
            'name' => 'Notification State '.$suffix,
        ]);
        $district = District::query()->create([
            'state_region_id' => $state->id,
            'name' => 'Notification District '.$suffix,
        ]);
        $township = Township::query()->create([
            'district_id' => $district->id,
            'name' => 'Notification Township '.$suffix,
        ]);
        $ward = Ward::query()->create([
            'township_id' => $township->id,
            'name' => 'Notification Ward '.$suffix,
        ]);

        return Address::query()->create([
            'ward_id' => $ward->id,
            'address_line' => 'Notification Avenue '.$suffix,
        ]);
    }
}
