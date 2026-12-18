<?php

namespace Tests\Feature;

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
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class InquiryStatusUpdateValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_status_and_drawer_uses_backend_contract(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $this->createUserWithRole('Agent', ['name' => 'Agent Alpha']);
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($customer, '2026-09-01', ['status' => 'new']);

        $page = $this->actingAs($admin)->get(route('role.inquiries.index', [
            'roleSlug' => 'admin',
        ]));

        $page->assertOk();
        $page->assertSee('<meta name="csrf-token" content="', false);
        $page->assertSee('method: \'PATCH\'', false);
        $page->assertSee('\'X-CSRF-TOKEN\': csrfToken', false);
        $page->assertSee('inquiryStatusUpdateUrl.replace(\'__INQUIRY_ID__\', inquiry.id)', false);
        $page->assertSee('body: JSON.stringify({ status: newStatus })', false);
        $page->assertSee('<option value="new">New</option>', false);
        $page->assertSee('<option value="contacted">Contacted</option>', false);
        $page->assertSee('<option value="in_progress">In Progress</option>', false);
        $page->assertSee('<option value="waiting_for_customer">Waiting for Customer</option>', false);
        $page->assertSee('<option value="closed">Closed</option>', false);

        $templateUrl = route('role.inquiries.status.update', [
            'roleSlug' => 'admin',
            'id' => '__INQUIRY_ID__',
        ]);
        $page->assertSee(json_encode($templateUrl), false);

        $this->actingAs($admin)
            ->patch(route('role.inquiries.status.update', [
                'roleSlug' => 'admin',
                'id' => $inquiry->id,
            ]), ['status' => 'in_progress'])
            ->assertRedirect();

        $this->assertDatabaseHas('inquiries', [
            'id' => $inquiry->id,
            'status' => 'in_progress',
        ]);
        $this->assertDatabaseHas('inquiry_status_history', [
            'inquiry_id' => $inquiry->id,
            'previous_status' => 'new',
            'new_status' => 'in_progress',
        ]);

        // Another valid transition.
        $this->actingAs($admin)
            ->patch(route('role.inquiries.status.update', [
                'roleSlug' => 'admin',
                'id' => $inquiry->id,
            ]), ['status' => 'waiting_for_customer'])
            ->assertRedirect();

        $this->assertDatabaseHas('inquiries', [
            'id' => $inquiry->id,
            'status' => 'waiting_for_customer',
        ]);

        $this->actingAs($admin)
            ->patch(route('role.inquiries.status.update', [
                'roleSlug' => 'admin',
                'id' => $inquiry->id,
            ]), ['status' => 'contacted'])
            ->assertRedirect();

        $this->assertDatabaseHas('inquiries', [
            'id' => $inquiry->id,
            'status' => 'contacted',
        ]);
    }

    public function test_agent_can_update_only_an_inquiry_assigned_to_them(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $agentA = $this->createUserWithRole('Agent');
        $agentB = $this->createUserWithRole('Agent');
        $customer = $this->createUserWithRole(CustomerRole::NAME);

        $assignedToA = $this->createInquiry($customer, '2026-09-02', ['status' => 'new']);
        $this->assign($assignedToA, $agentA, $admin);

        $assignedToB = $this->createInquiry($customer, '2026-09-03', ['status' => 'new']);
        $this->assign($assignedToB, $agentB, $admin);

        $unassigned = $this->createInquiry($customer, '2026-09-04', ['status' => 'new']);

        // Assigned agent can update their own inquiry.
        $this->actingAs($agentA)
            ->patch(route('role.inquiries.status.update', [
                'roleSlug' => 'agent',
                'id' => $assignedToA->id,
            ]), ['status' => 'closed'])
            ->assertRedirect();

        $this->assertDatabaseHas('inquiries', [
            'id' => $assignedToA->id,
            'status' => 'closed',
        ]);

        // Another agent cannot update it.
        $this->actingAs($agentB)
            ->patch(route('role.inquiries.status.update', [
                'roleSlug' => 'agent',
                'id' => $assignedToA->id,
            ]), ['status' => 'in_progress'])
            ->assertStatus(404);

        $this->assertDatabaseHas('inquiries', [
            'id' => $assignedToA->id,
            'status' => 'closed',
        ]);

        // An unassigned inquiry is outside an agent's authorized scope.
        $this->actingAs($agentA)
            ->patch(route('role.inquiries.status.update', [
                'roleSlug' => 'agent',
                'id' => $unassigned->id,
            ]), ['status' => 'in_progress'])
            ->assertStatus(404);

        $this->assertDatabaseHas('inquiries', [
            'id' => $unassigned->id,
            'status' => 'new',
        ]);
    }

    public function test_invalid_status_values_are_rejected(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $inquiry = $this->createInquiry($customer, '2026-09-05', ['status' => 'new']);

        foreach (['assigned', 'bogus', ''] as $invalidStatus) {
            $response = $this->actingAs($admin)->patchJson(route('role.inquiries.status.update', [
                'roleSlug' => 'admin',
                'id' => $inquiry->id,
            ]), ['status' => $invalidStatus]);

            $response->assertStatus(422);
            $response->assertJsonValidationErrors('status');
        }

        $this->assertDatabaseHas('inquiries', [
            'id' => $inquiry->id,
            'status' => 'new',
        ]);
    }

    private function assign(Inquiry $inquiry, User $agent, User $admin): void
    {
        InquiryAssignment::create([
            'inquiry_id' => $inquiry->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ]);
    }

    private function createUserWithRole(string $roleName, array $attributes = []): User
    {
        $role = Role::query()->firstOrCreate([
            'name' => $roleName,
            'guard_name' => 'web',
        ]);

        $user = User::factory()->create($attributes);
        $user->assignRole($role);

        return $user;
    }

    private function createInquiry(User $customer, string $createdAt, array $overrides = []): Inquiry
    {
        $suffix = Str::lower(Str::random(8));

        $category = PropertyCategory::create([
            'name' => 'Residence ' . $suffix,
            'slug' => 'residence-' . $suffix,
            'is_active' => true,
        ]);

        $owner = PropertyOwner::create([
            'name' => 'Owner ' . $suffix,
        ]);

        $property = Property::create([
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'created_by' => User::factory()->create()->id,
            'property_code' => 'INQ-' . Str::upper($suffix),
            'title' => 'Inquiry Residence ' . $suffix,
            'slug' => 'inquiry-residence-' . $suffix,
            'description' => 'An inquiry test residence.',
            'bedrooms' => 3,
            'bathrooms' => 2.5,
            'garage_spaces' => 1,
            'address_id' => $this->createAddress()->id,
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

        $inquiry = Inquiry::create(array_merge([
            'property_listing_id' => $listing->id,
            'customer_id' => $customer->id,
            'subject' => 'Inquiry ' . $suffix,
            'status' => 'new',
            'source' => 'test',
        ], $overrides));

        $inquiry->created_at = Carbon::parse($createdAt . ' 12:00:00');
        $inquiry->updated_at = Carbon::parse($createdAt . ' 12:00:00');
        $inquiry->save();

        return $inquiry->fresh();
    }

    private function createAddress(): Address
    {
        $suffix = Str::lower(Str::random(8));

        $country = Country::create(['name' => 'Country ' . $suffix]);
        $state = State::create([
            'country_id' => $country->id,
            'name' => 'State ' . $suffix,
        ]);
        $district = District::create([
            'state_region_id' => $state->id,
            'name' => 'District ' . $suffix,
        ]);
        $township = Township::create([
            'district_id' => $district->id,
            'name' => 'Township ' . $suffix,
        ]);
        $ward = Ward::create([
            'township_id' => $township->id,
            'name' => 'Ward ' . $suffix,
        ]);

        return Address::create([
            'ward_id' => $ward->id,
            'address_line' => 'No. 12, Inquiry Avenue, ' . Str::headline($suffix),
        ]);
    }
}
