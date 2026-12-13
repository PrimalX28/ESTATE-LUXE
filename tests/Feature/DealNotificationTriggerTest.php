<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\AppNotification;
use App\Models\Country;
use App\Models\Deal;
use App\Models\District;
use App\Models\Inquiry;
use App\Models\InquiryAssignment;
use App\Models\Property;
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

    public function test_creation_notifies_the_customer_and_stored_agent(): void
    {
        $setup = $this->createSetup();
        $this->actAsRole($setup['admin'], 'Admin');

        $deal = app(DealService::class)->create([
            'inquiry_id' => $setup['inquiry']->id,
            'notes' => 'Initial terms confirmed.',
        ]);

        $this->assertSame('pending', $deal->status);
        $this->assertNotificationRecipients('deal.created', [
            $setup['customer']->id,
            $setup['agent']->id,
        ]);
        $this->assertNotificationData('deal.created', [
            'deal_id' => $deal->id,
            'inquiry_id' => $setup['inquiry']->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'deal.created',
            'user_id' => $setup['admin']->id,
        ]);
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
        $this->actAsRole($setup['admin'], 'Admin');

        app(DealService::class)->create([
            'inquiry_id' => $setup['inquiry']->id,
        ]);

        $this->assertNotificationRecipients('deal.created', [$setup['agent']->id]);
        $this->assertDatabaseMissing('notifications', [
            'type' => 'deal.created',
            'user_id' => $setup['customer']->id,
        ]);
    }

    public function test_duplicate_customer_and_agent_recipient_is_notified_once(): void
    {
        $setup = $this->createSetup(customerIsAgent: true);
        $this->actAsRole($setup['admin'], 'Admin');

        app(DealService::class)->create([
            'inquiry_id' => $setup['inquiry']->id,
        ]);

        $this->assertNotificationRecipients('deal.created', [$setup['customer']->id]);
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_completion_transition_notifies_both_parties(): void
    {
        $this->assertStatusTransitionNotification('pending', 'completed', 'deal.completed');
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
        $this->actAsRole($setup['admin'], 'Admin');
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
                'status' => 'completed',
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
        $this->actAsRole($setup['admin'], 'Admin');
        $deal = app(DealService::class)->create([
            'inquiry_id' => $setup['inquiry']->id,
        ]);
        $newAgent = $this->makeUser(['Agent']);

        app(InquiryService::class)->assignAgent($setup['inquiry']->id, $newAgent->id);

        $this->assertSame($setup['agent']->id, $deal->fresh()->agent_id);
        $this->assertNotificationRecipients('deal.created', [
            $setup['customer']->id,
            $setup['agent']->id,
        ]);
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

        $this->assertSame(2, AppNotification::query()->where('type', 'like', 'deal.%')->count());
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

    private function createSetup(bool $customerIsAgent = false): array
    {
        $admin = $this->makeUser(['Admin']);
        $customer = $this->makeUser(
            $customerIsAgent ? [CustomerRole::NAME, 'Agent'] : [CustomerRole::NAME]
        );
        $agent = $customerIsAgent ? $customer : $this->makeUser(['Agent']);
        $inquiry = $this->createInquiry($customer);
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

        return compact('admin', 'customer', 'agent', 'inquiry', 'assignment');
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
            'area' => 1800,
            'area_unit' => 'sqft',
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
