<?php

namespace Tests\Feature;

use App\Http\Requests\StoreDealRequest;
use App\Models\Address;
use App\Models\Country;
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
use App\Support\CustomerRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Tests\TestCase;

class InquiryAgreementConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_confirm_their_own_inquiry(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($customer);

        $this->postCustomerConfirmation($customer, $inquiry, '250000.00', 'MMK')
            ->assertRedirect();

        $this->assertDatabaseHas('inquiries', [
            'id' => $inquiry->id,
            'agreed_amount' => '250000.00',
            'agreed_currency' => 'MMK',
        ]);
        $this->assertNotNull($inquiry->fresh()->customer_agreed_at);
    }

    public function test_another_customer_cannot_confirm_the_inquiry(): void
    {
        $owner = $this->createUserWithRole(CustomerRole::NAME);
        $anotherCustomer = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($owner);

        $this->postCustomerConfirmation($anotherCustomer, $inquiry, '250000.00', 'MMK')
            ->assertForbidden();

        $this->assertNull($inquiry->fresh()->customer_agreed_at);
        $this->assertNull($inquiry->fresh()->agreed_amount);
    }

    public function test_currently_assigned_agent_can_confirm(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($customer);
        $assignment = $this->assignAgent($inquiry, $agent, $admin);

        $this->postAgentConfirmation($agent, $inquiry, '250000.00', 'MMK')
            ->assertRedirect();

        $inquiry = $inquiry->fresh();
        $this->assertNotNull($inquiry->agent_agreed_at);
        $this->assertSame($assignment->id, $inquiry->agent_agreed_assignment_id);
    }

    public function test_unassigned_agent_cannot_confirm(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $assignedAgent = $this->createUserWithRole('Agent');
        $unassignedAgent = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($customer);
        $this->assignAgent($inquiry, $assignedAgent, $admin);

        $this->postAgentConfirmation($unassignedAgent, $inquiry, '250000.00', 'MMK')
            ->assertForbidden();

        $this->assertNull($inquiry->fresh()->agent_agreed_at);
        $this->assertNull($inquiry->fresh()->agent_agreed_assignment_id);
    }

    public function test_admin_cannot_confirm_for_either_party(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($customer);
        $this->assignAgent($inquiry, $agent, $admin);

        $this->asRole($admin, 'Admin');
        $this->post(route('role.inquiries.agreement.customer.confirm', [
            'roleSlug' => 'admin',
            'id' => $inquiry->id,
        ]), [
            'agreed_amount' => '250000.00',
            'agreed_currency' => 'MMK',
        ])->assertForbidden();

        $this->post(route('role.inquiries.agreement.agent.confirm', [
            'roleSlug' => 'admin',
            'id' => $inquiry->id,
        ]), [
            'agreed_amount' => '250000.00',
            'agreed_currency' => 'MMK',
        ])->assertForbidden();

        $this->assertNull($inquiry->fresh()->customer_agreed_at);
        $this->assertNull($inquiry->fresh()->agent_agreed_at);
    }

    public function test_both_parties_can_confirm_matching_terms_when_inquiry_is_closed(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($customer, ['status' => 'closed']);
        $assignment = $this->assignAgent($inquiry, $agent, $admin);

        $this->postCustomerConfirmation($customer, $inquiry, '250000.00', 'MMK')
            ->assertRedirect();
        $this->postAgentConfirmation($agent, $inquiry, '250000.00', 'MMK')
            ->assertRedirect();

        $inquiry = $inquiry->fresh();
        $this->assertNotNull($inquiry->customer_agreed_at);
        $this->assertNotNull($inquiry->agent_agreed_at);
        $this->assertSame($assignment->id, $inquiry->agent_agreed_assignment_id);
        $this->assertSame('250000.00', $inquiry->agreed_amount);
        $this->assertSame('MMK', $inquiry->agreed_currency);
    }

    public function test_second_party_mismatched_terms_are_rejected_without_changing_the_first_confirmation(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($customer);
        $this->assignAgent($inquiry, $agent, $admin);

        $this->postCustomerConfirmation($customer, $inquiry, '250000.00', 'MMK')
            ->assertRedirect();
        $customerConfirmationAt = $inquiry->fresh()->customer_agreed_at;

        $this->postAgentConfirmation($agent, $inquiry, '250001.00', 'MMK')
            ->assertSessionHasErrors('agreed_amount');
        $this->postAgentConfirmation($agent, $inquiry, '250000.00', 'USD')
            ->assertSessionHasErrors('agreed_currency');

        $inquiry = $inquiry->fresh();
        $this->assertSame('250000.00', $inquiry->agreed_amount);
        $this->assertSame('MMK', $inquiry->agreed_currency);
        $this->assertEquals($customerConfirmationAt, $inquiry->customer_agreed_at);
        $this->assertNull($inquiry->agent_agreed_at);
        $this->assertNull($inquiry->agent_agreed_assignment_id);
    }

    public function test_changing_terms_after_both_parties_confirm_resets_the_other_confirmation(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($customer);
        $this->assignAgent($inquiry, $agent, $admin);

        $this->postCustomerConfirmation($customer, $inquiry, '250000.00', 'MMK')
            ->assertRedirect();
        $this->postAgentConfirmation($agent, $inquiry, '250000.00', 'MMK')
            ->assertRedirect();
        $this->assertNotNull($inquiry->fresh()->agent_agreed_at);

        $this->postCustomerConfirmation($customer, $inquiry, '260000.00', 'USD')
            ->assertRedirect();

        $inquiry = $inquiry->fresh();
        $this->assertSame('260000.00', $inquiry->agreed_amount);
        $this->assertSame('USD', $inquiry->agreed_currency);
        $this->assertNotNull($inquiry->customer_agreed_at);
        $this->assertNull($inquiry->agent_agreed_at);
        $this->assertNull($inquiry->agent_agreed_assignment_id);
    }

    public function test_reassigning_an_inquiry_invalidates_the_previous_agent_confirmation(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $previousAgent = $this->createUserWithRole('Agent');
        $newAgent = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($customer);
        $this->assignAgent($inquiry, $previousAgent, $admin);

        $this->postCustomerConfirmation($customer, $inquiry, '250000.00', 'MMK')
            ->assertRedirect();
        $this->postAgentConfirmation($previousAgent, $inquiry, '250000.00', 'MMK')
            ->assertRedirect();
        $this->assertNotNull($inquiry->fresh()->agent_agreed_at);

        $this->asRole($admin, 'Admin');
        $this->post(route('role.inquiries.assign', [
            'roleSlug' => 'admin',
            'id' => $inquiry->id,
        ]), [
            'agent_id' => $newAgent->id,
        ])->assertRedirect();

        $inquiry = $inquiry->fresh();
        $this->assertNotNull($inquiry->customer_agreed_at);
        $this->assertNull($inquiry->agent_agreed_at);
        $this->assertNull($inquiry->agent_agreed_assignment_id);
        $this->assertSame($newAgent->id, $inquiry->currentAssignment->agent_id);
    }

    public function test_store_deal_request_rejects_an_inquiry_without_both_valid_confirmations(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($customer);
        $this->assignAgent($inquiry, $agent, $admin);

        $this->assertDealRequestHasErrors([
            'inquiry_id' => $inquiry->id,
            'agent_id' => $agent->id,
            'agreed_amount' => '250000.00',
            'currency' => 'MMK',
            'status' => 'pending',
        ], ['inquiry_id', 'agent_id']);
    }

    public function test_store_deal_request_requires_current_assignment_and_matching_confirmed_terms(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createUserWithRole('Agent');
        $previousAgent = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($customer);
        $previousAssignment = InquiryAssignment::create([
            'inquiry_id' => $inquiry->id,
            'agent_id' => $previousAgent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now()->subDay(),
            'unassigned_at' => now(),
        ]);
        $currentAssignment = $this->assignAgent($inquiry, $agent, $admin);
        $payload = [
            'inquiry_id' => $inquiry->id,
            'agent_id' => $agent->id,
            'agreed_amount' => '250000.00',
            'currency' => 'MMK',
            'status' => 'pending',
        ];

        $inquiry->update([
            'agreed_amount' => '250000.00',
            'agreed_currency' => 'MMK',
            'customer_agreed_at' => now(),
            'agent_agreed_at' => now(),
            'agent_agreed_assignment_id' => $previousAssignment->id,
        ]);
        $this->assertDealRequestHasErrors($payload, ['agent_id']);

        $inquiry->update(['agent_agreed_assignment_id' => $currentAssignment->id]);
        $this->assertSame('250000.00', $this->validateDealRequest($payload)['agreed_amount']);

        $this->assertDealRequestHasErrors(array_merge($payload, [
            'agent_id' => $previousAgent->id,
        ]), ['agent_id']);
        $this->assertDealRequestHasErrors(array_merge($payload, [
            'agreed_amount' => '250001.00',
        ]), ['agreed_amount']);
        $this->assertDealRequestHasErrors(array_merge($payload, [
            'currency' => 'USD',
        ]), ['currency']);

        $currentAssignment->update(['unassigned_at' => now()]);
        $this->assertDealRequestHasErrors($payload, ['agent_id']);
    }

    private function validateDealRequest(array $data): array
    {
        $request = StoreDealRequest::create('/deals', 'POST', $data);
        $request->setContainer(app());
        $request->setRedirector(app('redirect'));
        $request->validateResolved();

        return $request->validated();
    }

    private function assertDealRequestHasErrors(array $data, array $fields): void
    {
        try {
            $this->validateDealRequest($data);
        } catch (ValidationException $exception) {
            foreach ($fields as $field) {
                $this->assertArrayHasKey($field, $exception->errors());
            }

            return;
        }

        $this->fail('The Deal request accepted invalid agreement data.');
    }

    private function postCustomerConfirmation(
        User $customer,
        Inquiry $inquiry,
        string $amount,
        string $currency
    ) {
        $this->asRole($customer, CustomerRole::NAME);

        return $this->post(route('role.inquiries.agreement.customer.confirm', [
            'roleSlug' => 'customer',
            'id' => $inquiry->id,
        ]), [
            'agreed_amount' => $amount,
            'agreed_currency' => $currency,
        ]);
    }

    private function postAgentConfirmation(
        User $agent,
        Inquiry $inquiry,
        string $amount,
        string $currency
    ) {
        $this->asRole($agent, 'Agent');

        return $this->post(route('role.inquiries.agreement.agent.confirm', [
            'roleSlug' => 'agent',
            'id' => $inquiry->id,
        ]), [
            'agreed_amount' => $amount,
            'agreed_currency' => $currency,
        ]);
    }

    private function asRole(User $user, string $roleName): void
    {
        $role = $user->roles()->where('name', $roleName)->firstOrFail();
        $this->actingAs($user)->withSession(['active_role_id' => $role->id]);
        request()->attributes->remove('activeRole');
        request()->attributes->remove('availableRoles');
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

    private function createInquiry(User $customer, array $overrides = []): Inquiry
    {
        $suffix = Str::lower(Str::random(8));
        $category = PropertyCategory::create([
            'name' => 'Agreement Residence '.$suffix,
            'slug' => 'agreement-residence-'.$suffix,
            'is_active' => true,
        ]);
        $owner = PropertyOwner::create(['name' => 'Agreement Owner '.$suffix]);
        $property = Property::create([
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'created_by' => $customer->id,
            'property_code' => 'AGR-'.Str::upper($suffix),
            'title' => 'Agreement Residence '.$suffix,
            'slug' => 'agreement-residence-'.$suffix,
            'description' => 'An inquiry agreement test property.',
            'area' => 1800,
            'area_unit' => 'sqft',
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

        return Inquiry::create(array_merge([
            'property_listing_id' => $listing->id,
            'customer_id' => $customer->id,
            'subject' => 'Agreement inquiry '.$suffix,
            'status' => 'new',
            'source' => 'agreement-test',
        ], $overrides));
    }

    private function assignAgent(Inquiry $inquiry, User $agent, User $admin): InquiryAssignment
    {
        return InquiryAssignment::create([
            'inquiry_id' => $inquiry->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ]);
    }

    private function createAddress(string $suffix): Address
    {
        $country = Country::create(['name' => 'Agreement Country '.$suffix]);
        $state = State::create([
            'country_id' => $country->id,
            'name' => 'Agreement State '.$suffix,
        ]);
        $district = District::create([
            'state_region_id' => $state->id,
            'name' => 'Agreement District '.$suffix,
        ]);
        $township = Township::create([
            'district_id' => $district->id,
            'name' => 'Agreement Township '.$suffix,
        ]);
        $ward = Ward::create([
            'township_id' => $township->id,
            'name' => 'Agreement Ward '.$suffix,
        ]);

        return Address::create([
            'ward_id' => $ward->id,
            'address_line' => 'Agreement Avenue '.$suffix,
        ]);
    }
}
