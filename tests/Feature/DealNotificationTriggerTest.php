<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\AppNotification;
use App\Models\Appointment;
use App\Models\Country;
use App\Models\Deal;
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
use App\Services\DealService;
use App\Services\InquiryService;
use App\Services\PropertyService;
use App\Support\CustomerRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class DealNotificationTriggerTest extends TestCase
{
    use RefreshDatabase;

    public function test_agent_creation_notifies_the_customer_and_excludes_the_agent_actor(): void
    {
        $setup = $this->createSetup();
        $this->actAsRole($setup['agent'], 'Agent');

        $deal = app(DealService::class)->create([
            'inquiry_id' => $setup['inquiry']->id,
            'notes' => 'Initial terms confirmed.',
        ]);

        $this->assertSame('pending', $deal->status);
        $this->assertNotificationRecipients('deal.created', [
            $setup['customer']->id,
        ]);
        $this->assertNotificationData('deal.created', [
            'deal_id' => $deal->id,
            'inquiry_id' => $setup['inquiry']->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'deal.created',
            'user_id' => $setup['agent']->id,
        ]);
    }

    public function test_admin_cannot_create_deals_but_can_review_them(): void
    {
        $setup = $this->createSetup();
        $this->actAsRole($setup['admin'], 'Admin');

        $this->assertHttpFailure(
            fn () => app(DealService::class)->create([
                'inquiry_id' => $setup['inquiry']->id,
            ]),
            403
        );

        $this->get('/admin/deals/create')->assertNotFound();
        $this->post('/admin/deals', [
            'inquiry_id' => $setup['inquiry']->id,
        ])->assertNotFound();
        $this->assertDatabaseCount('deals', 0);

        $deal = $this->createDeal($setup);
        $this->get(route('role.deals.index', ['roleSlug' => 'admin']))->assertOk();
        $this->get(route('role.deals.show', [
            'roleSlug' => 'admin',
            'deal' => $deal->id,
        ]))->assertOk();
    }

    public function test_agent_can_access_creation_page_and_create_deal(): void
    {
        $setup = $this->createSetup();
        $this->actAsRole($setup['agent'], 'Agent');

        $this->get(route('role.agent-deals.create', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertSee('Create Deal')
            ->assertViewHas('eligibleInquiries', fn ($inquiries): bool =>
                $inquiries->contains('id', $setup['inquiry']->id));

        $this->post(route('role.deals.store', ['roleSlug' => 'agent']), [
            'inquiry_id' => $setup['inquiry']->id,
            'notes' => 'Created by the assigned Agent.',
        ])->assertRedirect();

        $deal = Deal::query()->sole();
        $this->assertSame($setup['inquiry']->id, $deal->inquiry_id);
        $this->assertSame($setup['agent']->id, $deal->agent_id);
        $this->assertSame('250000.00', $deal->agreed_amount);
        $this->assertSame('MMK', $deal->currency);
        $this->assertSame('pending', $deal->status);
    }

    public function test_creation_is_rejected_without_an_appointment(): void
    {
        $setup = $this->createSetup(createCompletedAppointment: false);
        $this->actAsRole($setup['agent'], 'Agent');

        $this->assertDealCreationRejected($setup['inquiry']);
        $this->assertDatabaseCount('deals', 0);
    }

    public function test_creation_is_rejected_for_pending_or_confirmed_appointments(): void
    {
        $setup = $this->createSetup(createCompletedAppointment: false);
        $appointment = $this->createAppointment(
            $setup['inquiry'],
            $setup['admin'],
            Appointment::STATUS_PENDING
        );
        $this->actAsRole($setup['agent'], 'Agent');

        $this->assertDealCreationRejected($setup['inquiry']);

        $appointment->update(['status' => Appointment::STATUS_CONFIRMED]);
        $this->assertDealCreationRejected($setup['inquiry']);
        $this->assertDatabaseCount('deals', 0);
    }

    public function test_creation_page_lists_only_inquiries_with_a_completed_appointment(): void
    {
        $setup = $this->createSetup(createCompletedAppointment: false);
        $createPage = route('role.agent-deals.create', ['roleSlug' => 'agent']);
        $this->actAsRole($setup['agent'], 'Agent');

        $this->get($createPage)
            ->assertOk()
            ->assertViewHas('eligibleInquiries', fn ($inquiries): bool => $inquiries->isEmpty());

        $appointment = $this->createAppointment(
            $setup['inquiry'],
            $setup['admin'],
            Appointment::STATUS_PENDING
        );
        $this->get($createPage)
            ->assertOk()
            ->assertViewHas('eligibleInquiries', fn ($inquiries): bool => $inquiries->isEmpty());

        $appointment->update(['status' => Appointment::STATUS_CONFIRMED]);
        $this->get($createPage)
            ->assertOk()
            ->assertViewHas('eligibleInquiries', fn ($inquiries): bool => $inquiries->isEmpty());

        $appointment->update(['status' => Appointment::STATUS_COMPLETED]);
        $this->get($createPage)
            ->assertOk()
            ->assertViewHas('eligibleInquiries', fn ($inquiries): bool =>
                $inquiries->contains('id', $setup['inquiry']->id));
    }

    public function test_completed_appointment_for_another_inquiry_does_not_authorize_creation(): void
    {
        $setup = $this->createSetup(createCompletedAppointment: false);
        $otherInquiry = $this->createInquiry($setup['customer']);
        $this->createAppointment(
            $otherInquiry,
            $setup['admin'],
            Appointment::STATUS_COMPLETED
        );
        $this->actAsRole($setup['agent'], 'Agent');

        $this->assertDealCreationRejected($setup['inquiry']);
        $this->assertDatabaseCount('deals', 0);
    }

    public function test_old_property_agent_cannot_create_after_reassignment_of_a_closed_inquiry(): void
    {
        $setup = $this->createSetup();
        $setup['inquiry']->update(['status' => 'closed']);
        $newAgent = $this->makeUser(['Agent']);
        $propertyId = (int) $setup['inquiry']->propertyListing->property_id;
        $this->actAsRole($setup['admin'], 'Admin');

        app(PropertyService::class)->assignAgent($propertyId, (int) $newAgent->getKey());

        $staleInquiry = $setup['inquiry']->fresh();
        $this->assertNotNull($staleInquiry->agent_agreed_at);
        $this->assertSame(
            $setup['agent']->id,
            $staleInquiry->currentAssignment->agent_id
        );
        $this->assertSame(
            (int) $staleInquiry->currentAssignment->getKey(),
            (int) $staleInquiry->agent_agreed_assignment_id
        );

        $this->actAsRole($setup['agent'], 'Agent');
        $this->get(route('role.agent-deals.create', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertViewHas('eligibleInquiries', fn ($inquiries): bool =>
                ! $inquiries->contains('id', $setup['inquiry']->id));
        $this->assertDealCreationRejected($setup['inquiry']);
        $this->assertDatabaseCount('deals', 0);
    }

    public function test_new_current_property_agent_can_create_after_confirming_the_reassigned_inquiry(): void
    {
        $setup = $this->createSetup();
        $newAgent = $this->makeUser(['Agent']);
        $propertyId = (int) $setup['inquiry']->propertyListing->property_id;
        $this->actAsRole($setup['admin'], 'Admin');

        app(PropertyService::class)->assignAgent($propertyId, (int) $newAgent->getKey());

        $reassignedInquiry = $setup['inquiry']->fresh();
        $this->assertNull($reassignedInquiry->agent_agreed_at);
        $this->assertNull($reassignedInquiry->agent_agreed_assignment_id);

        $this->actAsRole($newAgent, 'Agent');
        app(InquiryService::class)->confirmAgreementAsAgent(
            (int) $reassignedInquiry->getKey(),
            '250000.00',
            'MMK'
        );

        $deal = app(DealService::class)->create([
            'inquiry_id' => $reassignedInquiry->getKey(),
        ]);

        $this->assertSame((int) $newAgent->getKey(), (int) $deal->agent_id);
        $this->assertSame('250000.00', $deal->agreed_amount);
        $this->assertSame('MMK', $deal->currency);
        $this->assertSame('pending', $deal->status);
    }

    public function test_duplicate_deal_for_an_inquiry_is_rejected(): void
    {
        $setup = $this->createSetup();
        $this->actAsRole($setup['agent'], 'Agent');

        app(DealService::class)->create([
            'inquiry_id' => $setup['inquiry']->id,
        ]);

        $this->assertDealCreationRejected($setup['inquiry']);
        $this->assertDatabaseCount('deals', 1);
    }

    public function test_creation_excludes_the_agent_actor(): void
    {
        $setup = $this->createSetup();
        $this->actAsRole($setup['agent'], 'Agent');

        $deal = app(DealService::class)->create([
            'inquiry_id' => $setup['inquiry']->id,
        ]);

        $this->assertNotificationRecipients('deal.created', [$setup['customer']->id]);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'deal.created',
            'user_id' => $setup['agent']->id,
        ]);
        $this->assertSame($setup['agent']->id, $deal->agent_id);
    }

    public function test_creation_skips_an_inactive_customer(): void
    {
        $setup = $this->createSetup();
        $setup['customer']->forceFill(['is_active' => false])->save();
        $this->actAsRole($setup['agent'], 'Agent');

        app(DealService::class)->create([
            'inquiry_id' => $setup['inquiry']->id,
        ]);

        $this->assertNotificationRecipients('deal.created', []);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'deal.created',
            'user_id' => $setup['customer']->id,
        ]);
    }

    public function test_creation_does_not_notify_the_agent_actor_when_the_customer_is_the_same_user(): void
    {
        $setup = $this->createSetup(customerIsAgent: true);
        $this->actAsRole($setup['agent'], 'Agent');

        app(DealService::class)->create([
            'inquiry_id' => $setup['inquiry']->id,
        ]);

        $this->assertNotificationRecipients('deal.created', []);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_admin_and_agent_cannot_manually_complete_deals(): void
    {
        $setup = $this->createSetup();
        $deal = $this->createDeal($setup);

        foreach ([
            [$setup['admin'], 'Admin'],
            [$setup['agent'], 'Agent'],
        ] as [$user, $role]) {
            $this->actAsRole($user, $role);

            try {
                app(DealService::class)->update($deal->id, [
                    'status' => 'completed',
                ]);
                $this->fail("{$role} should not be able to manually complete a Deal.");
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('status', $exception->errors());
            }
        }

        $this->assertSame('pending', $deal->fresh()->status);
        $this->assertNull($deal->fresh()->getRawOriginal('completed_at'));
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_cancellation_transition_notifies_both_parties(): void
    {
        $this->assertStatusTransitionNotification('pending', 'cancelled', 'deal.cancelled');
    }

    public function test_reopening_completed_deal_notifies_both_parties(): void
    {
        $this->assertStatusTransitionNotification('completed', 'pending', 'deal.reopened');
    }

    public function test_reopening_cancelled_deal_notifies_both_parties(): void
    {
        $this->assertStatusTransitionNotification('cancelled', 'pending', 'deal.reopened');
    }

    public function test_repeating_the_same_status_sends_no_notification(): void
    {
        $setup = $this->createSetup();
        $deal = $this->createDeal($setup, 'completed');
        $completedAt = (string) $deal->getRawOriginal('completed_at');
        $this->actAsRole($setup['admin'], 'Admin');

        $updated = app(DealService::class)->update($deal->id, [
            'status' => 'completed',
        ]);

        $this->assertSame($completedAt, (string) $updated->getRawOriginal('completed_at'));
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_notes_only_update_sends_no_notification(): void
    {
        $setup = $this->createSetup();
        $deal = $this->createDeal($setup);
        $this->actAsRole($setup['admin'], 'Admin');

        app(DealService::class)->update($deal->id, [
            'notes' => 'Updated notes only.',
        ]);

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_notification_failure_rolls_back_deal_creation(): void
    {
        $setup = $this->createSetup();
        $this->actAsRole($setup['agent'], 'Agent');
        $this->failNotificationWrites();

        try {
            app(DealService::class)->create([
                'inquiry_id' => $setup['inquiry']->id,
            ]);
            $this->fail('Notification failure should abort Deal creation.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Force Deal notification rollback.', $exception->getMessage());
        }

        $this->assertDatabaseCount('deals', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_notification_failure_rolls_back_deal_status_change(): void
    {
        $setup = $this->createSetup();
        $deal = $this->createDeal($setup);
        $this->actAsRole($setup['admin'], 'Admin');
        $this->failNotificationWrites();

        try {
            app(DealService::class)->update($deal->id, [
                'status' => 'cancelled',
            ]);
            $this->fail('Notification failure should abort the Deal status change.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Force Deal notification rollback.', $exception->getMessage());
        }

        $this->assertSame('pending', $deal->fresh()->status);
        $this->assertNull($deal->fresh()->getRawOriginal('completed_at'));
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_inquiry_reassignment_does_not_transfer_deal_notification_agent(): void
    {
        $setup = $this->createSetup();
        $this->actAsRole($setup['agent'], 'Agent');
        $deal = app(DealService::class)->create([
            'inquiry_id' => $setup['inquiry']->id,
        ]);
        $newAgent = $this->makeUser(['Agent']);
        $this->actAsRole($setup['admin'], 'Admin');

        app(InquiryService::class)->assignAgent($setup['inquiry']->id, $newAgent->id);

        $this->assertSame($setup['agent']->id, $deal->fresh()->agent_id);
        $this->assertNotificationRecipients('deal.created', [$setup['customer']->id]);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'deal.created',
            'user_id' => $newAgent->id,
        ]);

        try {
            app(DealService::class)->update($deal->id, [
                'status' => 'completed',
            ]);
            $this->fail('The existing agreement rules should reject this update after reassignment.');
        } catch (ValidationException) {
            $this->assertSame('pending', $deal->fresh()->status);
        }

        $this->assertSame(1, AppNotification::query()->where('type', 'like', 'deal.%')->count());
    }

    public function test_unauthorized_and_invalid_updates_create_no_notifications(): void
    {
        $setup = $this->createSetup();
        $deal = $this->createDeal($setup);
        $otherAgent = $this->makeUser(['Agent']);

        $this->actAsRole($setup['customer'], CustomerRole::NAME);
        $this->assertHttpFailure(
            fn () => app(DealService::class)->update($deal->id, ['status' => 'completed']),
            403
        );

        $this->actAsRole($otherAgent, 'Agent');
        $this->assertHttpFailure(
            fn () => app(DealService::class)->update($deal->id, ['status' => 'completed']),
            404
        );

        $this->actAsRole($setup['admin'], 'Admin');
        try {
            app(DealService::class)->update($deal->id, ['status' => 'invalid']);
            $this->fail('An unsupported Deal status should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertSame('pending', $deal->fresh()->status);
        $this->assertDatabaseCount('notifications', 0);
    }

    private function assertStatusTransitionNotification(
        string $previousStatus,
        string $status,
        string $type
    ): void {
        $setup = $this->createSetup();
        $deal = $this->createDeal($setup, $previousStatus);
        $this->actAsRole($setup['admin'], 'Admin');

        app(DealService::class)->update($deal->id, ['status' => $status]);

        $this->assertNotificationRecipients($type, [
            $setup['customer']->id,
            $setup['agent']->id,
        ]);
        $this->assertNotificationData($type, [
            'deal_id' => $deal->id,
            'inquiry_id' => $setup['inquiry']->id,
            'previous_status' => $previousStatus,
            'status' => $status,
        ]);
        $this->assertDatabaseCount('notifications', 2);
    }

    private function assertNotificationData(string $type, array $expected): void
    {
        $actual = AppNotification::query()->where('type', $type)->firstOrFail()->data;
        ksort($expected);
        ksort($actual);

        $this->assertSame($expected, $actual);
    }

    private function assertNotificationRecipients(string $type, array $expectedIds): void
    {
        $actualIds = AppNotification::query()
            ->where('type', $type)
            ->pluck('user_id')
            ->map(static fn ($id): int => (int) $id)
            ->sort()
            ->values()
            ->all();
        sort($expectedIds);

        $this->assertSame($expectedIds, $actualIds);
    }

    private function failNotificationWrites(): void
    {
        Event::listen('eloquent.creating: '.AppNotification::class, static function (): void {
            throw new RuntimeException('Force Deal notification rollback.');
        });
    }

    private function assertHttpFailure(callable $callback, int $status): void
    {
        try {
            $callback();
        } catch (HttpException $exception) {
            $this->assertSame($status, $exception->getStatusCode());

            return;
        }

        $this->fail("Expected HTTP {$status}.");
    }

    private function createSetup(
        bool $customerIsAgent = false,
        bool $createCompletedAppointment = true
    ): array {
        $admin = $this->makeUser(['Admin']);
        $customer = $this->makeUser(
            $customerIsAgent ? [CustomerRole::NAME, 'Agent'] : [CustomerRole::NAME]
        );
        $agent = $customerIsAgent ? $customer : $this->makeUser(['Agent']);
        $inquiry = $this->createInquiry($customer);
        $propertyAssignment = PropertyAssignment::query()->create([
            'property_id' => $inquiry->propertyListing->property_id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ]);
        $assignment = InquiryAssignment::query()->create([
            'inquiry_id' => $inquiry->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ]);

        $inquiry->update([
            'agreed_amount' => '250000.00',
            'agreed_currency' => 'MMK',
            'customer_agreed_at' => now(),
            'agent_agreed_at' => now(),
            'agent_agreed_assignment_id' => $assignment->id,
        ]);

        $appointment = $createCompletedAppointment
            ? $this->createAppointment($inquiry, $admin, Appointment::STATUS_COMPLETED)
            : null;

        return compact(
            'admin',
            'customer',
            'agent',
            'inquiry',
            'propertyAssignment',
            'assignment',
            'appointment'
        );
    }

    private function createAppointment(
        Inquiry $inquiry,
        User $creator,
        string $status
    ): Appointment {
        return Appointment::query()->create([
            'inquiry_id' => $inquiry->getKey(),
            'appointment_type' => 'viewing',
            'scheduled_at' => now()->subDay(),
            'duration_minutes' => 60,
            'status' => $status,
            'created_by' => $creator->getKey(),
        ]);
    }

    private function assertDealCreationRejected(Inquiry $inquiry): void
    {
        try {
            app(DealService::class)->create([
                'inquiry_id' => $inquiry->getKey(),
            ]);
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('inquiry_id', $exception->errors());

            return;
        }

        $this->fail('Deal creation should be rejected for an ineligible Inquiry.');
    }

    private function createDeal(array $setup, string $status = 'pending'): Deal
    {
        return Deal::query()->create([
            'inquiry_id' => $setup['inquiry']->id,
            'agent_id' => $setup['agent']->id,
            'agreed_amount' => '250000.00',
            'currency' => 'MMK',
            'status' => $status,
            'completed_at' => $status === 'completed' ? now()->subDay() : null,
            'notes' => 'Original notes.',
        ]);
    }

    private function actAsRole(User $user, string $roleName): void
    {
        $role = $this->role($roleName);
        $this->actingAs($user)->withSession(['active_role_id' => $role->id]);
        request()->attributes->remove('activeRole');
        request()->attributes->remove('availableRoles');
    }

    private function makeUser(array $roleNames): User
    {
        $user = User::factory()->create();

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
        $suffix = Str::lower(Str::random(8));
        $category = PropertyCategory::query()->create([
            'name' => 'Deal Notification Residence '.$suffix,
            'slug' => 'deal-notification-residence-'.$suffix,
            'is_active' => true,
        ]);
        $owner = PropertyOwner::query()->create([
            'name' => 'Deal Notification Owner '.$suffix,
        ]);
        $property = Property::query()->create([
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'created_by' => $customer->id,
            'property_code' => 'DNT-'.Str::upper($suffix),
            'title' => 'Deal Notification Residence '.$suffix,
            'slug' => 'deal-notification-residence-'.$suffix,
            'description' => 'A property for Deal notification tests.',
            'bedrooms' => 3,
            'bathrooms' => 2,
            'garage_spaces' => 1,
            'address_id' => $this->createAddress($suffix)->id,
            'approval_status' => 'approved',
            'reviewed_at' => now(),
        ]);
        $listing = PropertyListing::query()->create([
            'property_id' => $property->id,
            'purpose' => 'sale',
            'price' => 250000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);

        return Inquiry::query()->create([
            'property_listing_id' => $listing->id,
            'customer_id' => $customer->id,
            'subject' => 'Deal notification inquiry '.$suffix,
            'status' => 'new',
            'source' => 'deal-notification-test',
        ]);
    }

    private function createAddress(string $suffix): Address
    {
        $country = Country::query()->create([
            'name' => 'Deal Notification Country '.$suffix,
        ]);
        $state = State::query()->create([
            'country_id' => $country->id,
            'name' => 'Deal Notification State '.$suffix,
        ]);
        $district = District::query()->create([
            'state_region_id' => $state->id,
            'name' => 'Deal Notification District '.$suffix,
        ]);
        $township = Township::query()->create([
            'district_id' => $district->id,
            'name' => 'Deal Notification Township '.$suffix,
        ]);
        $ward = Ward::query()->create([
            'township_id' => $township->id,
            'name' => 'Deal Notification Ward '.$suffix,
        ]);

        return Address::query()->create([
            'ward_id' => $ward->id,
            'address_line' => 'Deal Notification Avenue '.$suffix,
        ]);
    }
}
