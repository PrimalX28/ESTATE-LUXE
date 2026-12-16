<?php

namespace Tests\Feature;

use App\Http\Requests\UpdateDealRequest;
use App\Models\Address;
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
use App\Repositories\DealRepository;
use App\Support\CustomerRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DealUpdateWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_transitioning_to_completed_is_rejected_outside_initial_contract_signing(): void
    {
        $deal = $this->createDeal();

        try {
            $this->repository()->update($deal->id, [
                'status' => 'completed',
            ]);
            $this->fail('A Deal cannot be manually completed.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertSame('pending', $deal->fresh()->status);
        $this->assertNull($deal->fresh()->getRawOriginal('completed_at'));
    }

    public function test_repeated_completed_update_preserves_completed_at(): void
    {
        $deal = $this->createDeal('completed', '2026-01-02 03:04:05');
        $originalCompletedAt = $deal->getRawOriginal('completed_at');

        $updated = $this->repository()->update($deal->id, [
            'status' => 'completed',
            'notes' => 'Updated notes',
        ]);

        $this->assertSame($originalCompletedAt, $updated->getRawOriginal('completed_at'));
    }

    public function test_transitioning_from_completed_to_pending_clears_completed_at(): void
    {
        $deal = $this->createDeal('completed', '2026-01-02 03:04:05');

        $updated = $this->repository()->update($deal->id, [
            'status' => 'pending',
        ]);

        $this->assertNull($updated->getRawOriginal('completed_at'));
    }

    public function test_transitioning_from_completed_to_cancelled_clears_completed_at(): void
    {
        $deal = $this->createDeal('completed', '2026-01-02 03:04:05');

        $updated = $this->repository()->update($deal->id, [
            'status' => 'cancelled',
        ]);

        $this->assertNull($updated->getRawOriginal('completed_at'));
    }

    public function test_status_and_notes_updates_preserve_original_agreed_terms(): void
    {
        $deal = $this->createDeal();

        $updated = $this->repository()->update($deal->id, [
            'status' => 'cancelled',
            'notes' => 'Reviewed by the team',
        ]);

        $this->assertSame('250000.00', (string) $updated->agreed_amount);
        $this->assertSame('MMK', $updated->currency);
        $this->assertSame('Reviewed by the team', $updated->notes);
    }

    public function test_update_request_accepts_status_and_notes_without_terms(): void
    {
        $validated = $this->validateUpdateRequest([
            'status' => 'pending',
            'notes' => 'Reviewed by the team',
        ]);

        $this->assertSame([
            'status' => 'pending',
            'notes' => 'Reviewed by the team',
        ], $validated);
    }

    public function test_update_request_rejects_client_supplied_terms_and_completion_time(): void
    {
        foreach ([
            'agreed_amount' => '250000.00',
            'currency' => 'MMK',
            'completed_at' => '2026-01-02 03:04:05',
        ] as $field => $value) {
            $this->assertUpdateRequestHasError([
                'status' => 'pending',
                'notes' => 'Allowed notes',
                $field => $value,
            ], $field);
        }
    }

    private function repository(): DealRepository
    {
        return app(DealRepository::class);
    }

    private function validateUpdateRequest(array $data): array
    {
        $request = UpdateDealRequest::create('/deals/1', 'PATCH', $data);
        $request->setContainer(app());
        $request->setRedirector(app('redirect'));
        $request->validateResolved();

        return $request->validated();
    }

    private function assertUpdateRequestHasError(array $data, string $field): void
    {
        try {
            $this->validateUpdateRequest($data);
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors());

            return;
        }

        $this->fail("The Deal update request accepted protected field [{$field}].");
    }

    private function createDeal(string $status = 'pending', ?string $completedAt = null): Deal
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($customer);
        $assignment = InquiryAssignment::create([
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

        return Deal::create([
            'inquiry_id' => $inquiry->id,
            'agent_id' => $agent->id,
            'agreed_amount' => '250000.00',
            'currency' => 'MMK',
            'status' => $status,
            'completed_at' => $completedAt,
            'notes' => 'Original notes',
        ]);
    }

    private function createUserWithRole(string $roleName): User
    {
        $role = Role::query()->firstOrCreate([
            'name' => $roleName,
            'guard_name' => 'web',
        ]);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createInquiry(User $customer): Inquiry
    {
        $suffix = Str::lower(Str::random(8));
        $category = PropertyCategory::create([
            'name' => 'Deal Update Residence '.$suffix,
            'slug' => 'deal-update-residence-'.$suffix,
            'is_active' => true,
        ]);
        $owner = PropertyOwner::create(['name' => 'Deal Update Owner '.$suffix]);
        $property = Property::create([
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'created_by' => $customer->id,
            'property_code' => 'DUT-'.Str::upper($suffix),
            'title' => 'Deal Update Residence '.$suffix,
            'slug' => 'deal-update-residence-'.$suffix,
            'description' => 'A property for Deal update tests.',
            'bedrooms' => 3,
            'bathrooms' => 2,
            'garage_spaces' => 1,
            'address_id' => $this->createAddress($suffix)->id,
            'approval_status' => 'approved',
            'reviewed_at' => now(),
        ]);
        $listing = PropertyListing::create([
            'property_id' => $property->id,
            'purpose' => 'sale',
            'price' => 250000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);

        return Inquiry::create([
            'property_listing_id' => $listing->id,
            'customer_id' => $customer->id,
            'subject' => 'Deal update inquiry '.$suffix,
            'status' => 'new',
            'source' => 'deal-update-test',
        ]);
    }

    private function createAddress(string $suffix): Address
    {
        $country = Country::create(['name' => 'Deal Update Country '.$suffix]);
        $state = State::create([
            'country_id' => $country->id,
            'name' => 'Deal Update State '.$suffix,
        ]);
        $district = District::create([
            'state_region_id' => $state->id,
            'name' => 'Deal Update District '.$suffix,
        ]);
        $township = Township::create([
            'district_id' => $district->id,
            'name' => 'Deal Update Township '.$suffix,
        ]);
        $ward = Ward::create([
            'township_id' => $township->id,
            'name' => 'Deal Update Ward '.$suffix,
        ]);

        return Address::create([
            'ward_id' => $ward->id,
            'address_line' => 'Deal Update Avenue '.$suffix,
        ]);
    }
}
