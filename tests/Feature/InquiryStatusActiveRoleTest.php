<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Country;
use App\Models\District;
use App\Models\Inquiry;
use App\Models\InquiryAssignment;
use App\Models\InquiryMessage;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyListing;
use App\Models\PropertyOwner;
use App\Models\Role;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\Ward;
use App\Repositories\InquiryRepository;
use App\Support\CustomerRole;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

class InquiryStatusActiveRoleTest extends TestCase
{
    use DatabaseTransactions;

    public function test_customer_active_role_is_denied_and_agent_active_role_can_update_assigned_inquiry(): void
    {
        $admin = $this->makeUser('Inquiry Admin', ['Admin']);
        $customerRole = $this->role(CustomerRole::NAME);
        $agentRole = $this->role('Agent');
        $dualRoleUser = $this->makeUser('Dual Role Inquiry User', [
            CustomerRole::NAME,
            'Agent',
        ]);
        $inquiry = $this->makeInquiry($dualRoleUser, 'Dual Role Inquiry');
        $this->assign($inquiry, $dualRoleUser, $admin);

        $this->asRole($dualRoleUser, $customerRole);
        $this->assertFalse(Gate::forUser($dualRoleUser)->allows('updateStatus', $inquiry));
        $this->patch(route('role.inquiries.status.update', [
            'roleSlug' => 'customer',
            'id' => $inquiry->id,
        ]), ['status' => 'in_progress'])->assertForbidden();
        $this->assertSame('new', $inquiry->fresh()->status);

        $this->asRole($dualRoleUser, $agentRole);
        $this->assertTrue(Gate::forUser($dualRoleUser)->allows('updateStatus', $inquiry));
        $this->patch(route('role.inquiries.status.update', [
            'roleSlug' => 'agent',
            'id' => $inquiry->id,
        ]), ['status' => 'in_progress'])->assertRedirect();
        $this->assertSame('in_progress', $inquiry->fresh()->status);
    }

    public function test_agent_without_current_assignment_cannot_update_status(): void
    {
        $agent = $this->makeUser('Unassigned Inquiry Agent', ['Agent']);
        $admin = $this->makeUser('Assignment History Admin', ['Admin']);
        $customer = $this->makeUser('Inquiry Customer', [CustomerRole::NAME]);
        $inquiry = $this->makeInquiry($customer, 'Unassigned Inquiry');
        InquiryAssignment::create([
            'inquiry_id' => $inquiry->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now()->subDay(),
            'unassigned_at' => now(),
        ]);

        $this->asRole($agent, $this->role('Agent'));
        $this->patch(route('role.inquiries.status.update', [
            'roleSlug' => 'agent',
            'id' => $inquiry->id,
        ]), ['status' => 'closed'])->assertNotFound();

        try {
            app(InquiryRepository::class)->updateStatus($inquiry->id, 'closed');
            $this->fail('Repository should reject an Agent without a current assignment.');
        } catch (HttpExceptionInterface $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertSame('new', $inquiry->fresh()->status);
    }

    public function test_admin_active_role_retains_status_management_access(): void
    {
        $admin = $this->makeUser('Active Inquiry Admin', ['Admin']);
        $customer = $this->makeUser('Admin Test Customer', [CustomerRole::NAME]);
        $inquiry = $this->makeInquiry($customer, 'Admin Status Inquiry');

        $this->asRole($admin, $this->role('Admin'));
        $this->assertTrue(Gate::forUser($admin)->allows('updateStatus', $inquiry));
        $this->patch(route('role.inquiries.status.update', [
            'roleSlug' => 'admin',
            'id' => $inquiry->id,
        ]), ['status' => 'closed'])->assertRedirect();
        $this->assertSame('closed', $inquiry->fresh()->status);
    }

    public function test_admin_inquiry_assignment_requires_the_active_admin_role(): void
    {
        $adminRole = $this->role('Admin');
        $agentRole = $this->role('Agent');
        $dualRoleUser = $this->makeUser('Dual Role Inquiry Admin', ['Admin', 'Agent']);
        $agent = $this->makeUser('Inquiry Assignment Target', ['Agent']);
        $admin = $this->makeUser('Inquiry Assignment Fixture Admin', ['Admin']);
        $customer = $this->makeUser('Assignment Context Customer', [CustomerRole::NAME]);
        $inquiry = $this->makeInquiry($customer, 'Active Role Assignment Inquiry');
        $this->assign($inquiry, $dualRoleUser, $admin);

        $this->asRole($dualRoleUser, $agentRole);
        $this->assertFalse(Gate::forUser($dualRoleUser)->allows('assign', $inquiry));
        $this->post(route('role.inquiries.assign', [
            'roleSlug' => 'agent',
            'id' => $inquiry->id,
        ]), ['agent_id' => $agent->id])->assertForbidden();

        try {
            app(InquiryRepository::class)->assignAgent($inquiry->id, $agent->id);
            $this->fail('An Admin role must not authorize inquiry assignment outside Admin context.');
        } catch (HttpExceptionInterface $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertDatabaseMissing('inquiry_assignments', [
            'inquiry_id' => $inquiry->id,
            'agent_id' => $agent->id,
        ]);

        $this->asRole($dualRoleUser, $adminRole);
        $this->post(route('role.inquiries.assign', [
            'roleSlug' => 'admin',
            'id' => $inquiry->id,
        ]), ['agent_id' => $agent->id])->assertRedirect();

        $this->assertTrue(Gate::forUser($dualRoleUser)->allows('assign', $inquiry));
        $this->assertDatabaseHas('inquiry_assignments', [
            'inquiry_id' => $inquiry->id,
            'agent_id' => $agent->id,
            'unassigned_at' => null,
        ]);
    }

    public function test_active_role_fix_preserves_agent_and_customer_owned_messaging(): void
    {
        $admin = $this->makeUser('Messaging Admin', ['Admin']);
        $dualRoleUser = $this->makeUser('Messaging Dual User', [
            CustomerRole::NAME,
            'Agent',
        ]);
        $otherCustomer = $this->makeUser('Other Inquiry Customer', [CustomerRole::NAME]);
        $ownedInquiry = $this->makeInquiry($dualRoleUser, 'Owned Assigned Inquiry');
        $otherInquiry = $this->makeInquiry($otherCustomer, 'Other Customer Inquiry');
        $this->assign($ownedInquiry, $dualRoleUser, $admin);

        $this->asRole($dualRoleUser, $this->role(CustomerRole::NAME));
        $this->post(route('role.inquiries.messages.store', [
            'roleSlug' => 'customer',
            'id' => $ownedInquiry->id,
        ]), ['message' => 'Customer-owned message.'])->assertRedirect();
        $this->assertDatabaseHas('inquiry_messages', [
            'inquiry_id' => $ownedInquiry->id,
            'sender_id' => $dualRoleUser->id,
            'message' => 'Customer-owned message.',
        ]);

        $this->asRole($dualRoleUser, $this->role('Agent'));
        $this->post(route('role.inquiries.messages.store', [
            'roleSlug' => 'agent',
            'id' => $ownedInquiry->id,
        ]), ['message' => 'Assigned agent message.'])->assertRedirect();
        $this->assertDatabaseHas('inquiry_messages', [
            'inquiry_id' => $ownedInquiry->id,
            'sender_id' => $dualRoleUser->id,
            'message' => 'Assigned agent message.',
        ]);

        $this->asRole($dualRoleUser, $this->role(CustomerRole::NAME));
        $this->post(route('role.inquiries.messages.store', [
            'roleSlug' => 'customer',
            'id' => $otherInquiry->id,
        ]), ['message' => 'Unauthorized customer message.'])->assertNotFound();
        $this->assertDatabaseMissing('inquiry_messages', [
            'inquiry_id' => $otherInquiry->id,
            'message' => 'Unauthorized customer message.',
        ]);
    }

    private function asRole(User $user, Role $role): void
    {
        $this->actingAs($user)->withSession(['active_role_id' => $role->id]);
        request()->attributes->remove('activeRole');
        request()->attributes->remove('availableRoles');
    }

    private function role(string $name): Role
    {
        return Role::query()->firstOrCreate([
            'name' => $name,
            'guard_name' => 'web',
        ]);
    }

    private function makeUser(string $name, array $roleNames): User
    {
        $user = User::factory()->create(['name' => $name]);
        foreach ($roleNames as $roleName) {
            $user->assignRole($this->role($roleName));
        }

        return $user;
    }

    private function makeInquiry(User $customer, string $title): Inquiry
    {
        $suffix = Str::lower(Str::random(8));
        $category = PropertyCategory::create([
            'name' => 'Status Test '.$suffix,
            'slug' => 'status-test-'.$suffix,
            'is_active' => true,
        ]);
        $owner = PropertyOwner::create(['name' => 'Status Test Owner '.$suffix]);
        $property = Property::create([
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'created_by' => $customer->id,
            'property_code' => 'IST-'.strtoupper($suffix),
            'title' => $title,
            'slug' => Str::slug($title).'-'.$suffix,
            'description' => 'Active-role inquiry test fixture.',
            'area' => 1200,
            'area_unit' => 'sqft',
            'bedrooms' => 2,
            'bathrooms' => 1,
            'garage_spaces' => 0,
            'address_id' => $this->makeAddress($suffix)->id,
            'approval_status' => 'approved',
            'reviewed_at' => now(),
        ]);
        $listing = PropertyListing::create([
            'property_id' => $property->id,
            'purpose' => 'sale',
            'price' => 150000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);

        return Inquiry::create([
            'property_listing_id' => $listing->id,
            'customer_id' => $customer->id,
            'subject' => $title,
            'status' => 'new',
            'source' => 'active-role-test',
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

    private function makeAddress(string $suffix): Address
    {
        $country = Country::create(['name' => 'Status Test Country '.$suffix]);
        $state = State::create(['country_id' => $country->id, 'name' => 'Status Test State '.$suffix]);
        $district = District::create(['state_region_id' => $state->id, 'name' => 'Status Test District '.$suffix]);
        $township = Township::create(['district_id' => $district->id, 'name' => 'Status Test Township '.$suffix]);
        $ward = Ward::create(['township_id' => $township->id, 'name' => 'Status Test Ward '.$suffix]);

        return Address::create([
            'ward_id' => $ward->id,
            'address_line' => 'Status Test Avenue '.$suffix,
        ]);
    }
}
