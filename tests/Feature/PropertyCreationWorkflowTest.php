<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\AgencySetting;
use App\Models\Country;
use App\Models\District;
use App\Models\Property;
use App\Models\PropertyAssignment;
use App\Models\PropertyCategory;
use App\Models\PropertyOwner;
use App\Models\Permission;
use App\Models\Role;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\Ward;
use App\Services\PropertyService;
use App\Support\AdminDashboardAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

class PropertyCreationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_agent_creation_uses_server_controlled_values_and_listing_details(): void
    {
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        $payload = $this->validPayload();
        $payload['listing_status'] = 'sold';
        $payload['created_by'] = User::factory()->create()->id;
        $payload['property_code'] = 'CLIENT-SUPPLIED-CODE';
        $payload['slug'] = 'client-supplied-slug';
        $payload['approval_status'] = 'approved';

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->post(route('properties.store'), $payload)
            ->assertRedirect(route('role.property-management', ['roleSlug' => 'agent']));

        $property = Property::query()->where('title', $payload['title'])->firstOrFail();
        $this->assertSame($agent->id, $property->created_by);
        $this->assertSame('pending', $property->approval_status);
        $this->assertNotSame('CLIENT-SUPPLIED-CODE', $property->property_code);
        $this->assertNotSame('client-supplied-slug', $property->slug);
        $this->assertDatabaseHas('property_listings', [
            'property_id' => $property->id,
            'purpose' => 'rent',
            'price' => '1234.56',
            'currency' => 'SGD',
            'listing_status' => 'available',
        ]);
        $this->assertDatabaseMissing('property_assignments', [
            'property_id' => $property->id,
        ]);
    }

    public function test_listing_fields_are_required_and_invalid_values_are_rejected(): void
    {
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        $payload = $this->validPayload();
        unset($payload['purpose'], $payload['price'], $payload['currency'], $payload['listing_status']);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->from(route('properties.create'))
            ->post(route('properties.store'), $payload)
            ->assertSessionHasErrors(['purpose', 'price', 'currency', 'listing_status']);

        $payload = $this->validPayload();
        $payload['purpose'] = 'lease';
        $payload['price'] = 0;
        $payload['currency'] = 'EUR';
        $payload['listing_status'] = 'unlisted';

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->from(route('properties.create'))
            ->followingRedirects()
            ->post(route('properties.store'), $payload)
            ->assertOk()
            ->assertSee('The selected purpose is invalid.')
            ->assertSee('The price field must be greater than 0.')
            ->assertSee('The selected currency is invalid.')
            ->assertSee('The selected listing status is invalid.');
    }

    public function test_listing_values_are_preserved_after_other_validation_errors(): void
    {
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        $payload = $this->validPayload();
        unset($payload['category_id']);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->from(route('properties.create'))
            ->followingRedirects()
            ->post(route('properties.store'), $payload)
            ->assertOk()
            ->assertSee('value="rent" selected', false)
            ->assertSee('value="1234.56"', false)
            ->assertSee('value="SGD" selected', false)
            ->assertSee('name="listing_status" value="available"', false);
    }

    public function test_new_property_forms_default_to_agency_currency_and_allow_an_alternative(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $address = $this->createAddress(Str::lower(Str::random(8)));
        $setting = new AgencySetting([
            'agency_name' => 'ESTATE LUXE',
            'address_id' => $address->id,
            'currency' => 'USD',
            'timezone' => 'Asia/Yangon',
        ]);
        $setting->id = 1;
        $setting->save();

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('properties.create'))
            ->assertOk()
            ->assertSee('<option value="USD" selected>USD ($)</option>', false)
            ->assertSee('value="SGD"', false);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.add-property', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee('<option value="USD" selected>USD ($)</option>', false)
            ->assertSee('value="SGD"', false);

        $payload = $this->validPayload();
        $payload['currency'] = 'SGD';

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->post(route('properties.store'), $payload)
            ->assertRedirect(route('role.property-management', ['roleSlug' => 'admin']));

        $property = Property::query()->where('title', $payload['title'])->firstOrFail();
        $this->assertDatabaseHas('property_listings', [
            'property_id' => $property->id,
            'currency' => 'SGD',
        ]);
    }

    public function test_agent_role_is_not_enough_when_another_role_is_active(): void
    {
        [$user, , $customerRole] = $this->createUserWithRoles('Agent', 'Customer');
        $session = ['active_role_id' => $customerRole->id];

        $this->actingAs($user)
            ->withSession($session)
            ->get(route('properties.create'))
            ->assertForbidden();

        $this->actingAs($user)
            ->withSession($session)
            ->post(route('properties.store'), $this->validPayload())
            ->assertForbidden();
    }

    public function test_admin_creation_keeps_its_approval_and_listing_status_behavior(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $payload = $this->validPayload();
        $payload['listing_status'] = 'reserved';

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->post(route('properties.store'), $payload)
            ->assertRedirect(route('role.property-management', ['roleSlug' => 'admin']));

        $property = Property::query()->where('title', $payload['title'])->firstOrFail();
        $this->assertSame($admin->id, $property->created_by);
        $this->assertSame('approved', $property->approval_status);
        $this->assertDatabaseHas('property_listings', [
            'property_id' => $property->id,
            'listing_status' => 'reserved',
        ]);
    }

    public function test_property_admin_actions_require_the_active_admin_role(): void
    {
        [$user, $adminRole, $agentRole] = $this->createUserWithRoles('Admin', 'Agent');
        [$agent] = $this->createUserWithRoles('Agent');
        $property = $this->createProperty($user);

        $this->actingAs($user)
            ->withSession(['active_role_id' => $agentRole->id])
            ->post(route('properties.approve', ['id' => $property->id]))
            ->assertForbidden();

        $this->actingAs($user)
            ->withSession(['active_role_id' => $agentRole->id])
            ->post(route('properties.reject', ['id' => $property->id]), [
                'reason' => 'Not authorized.',
            ])
            ->assertForbidden();

        try {
            app(PropertyService::class)->assignAgent($property->id, $agent->id);
            $this->fail('An Admin role must not authorize property assignment outside Admin context.');
        } catch (HttpExceptionInterface $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertDatabaseMissing('property_assignments', [
            'property_id' => $property->id,
            'agent_id' => $agent->id,
        ]);

        $this->actingAs($user)
            ->withSession(['active_role_id' => $adminRole->id])
            ->post(route('properties.approve', ['id' => $property->id]))
            ->assertRedirect();

        $this->assertSame('approved', $property->fresh()->approval_status);
    }

    public function test_admin_can_approve_and_reject_properties_through_management_actions(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        [$creator] = $this->createUserWithRoles('Agent');
        $property = $this->createProperty($creator);
        $managementUrl = route('role.property-management', ['roleSlug' => 'admin']);
        $approveUrl = route('properties.approve', ['id' => $property->id]);
        $rejectUrl = route('properties.reject', ['id' => $property->id]);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($managementUrl)
            ->assertOk()
            ->assertSee('const propertyApproveUrlTemplate', false)
            ->assertSee('const propertyRejectUrlTemplate', false)
            ->assertSee('propertyApprovalActionForm', false);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->from($managementUrl)
            ->post($rejectUrl, ['reason' => ''])
            ->assertRedirect($managementUrl)
            ->assertSessionHasErrors(['reason']);

        $this->assertSame('pending', $property->fresh()->approval_status);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->from($managementUrl)
            ->post($approveUrl, ['reason' => 'Documents verified.'])
            ->assertRedirect($managementUrl)
            ->assertSessionHas('success');

        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'approval_status' => 'approved',
        ]);
        $this->assertDatabaseHas('property_approval_history', [
            'property_id' => $property->id,
            'new_status' => 'approved',
            'remarks' => 'Documents verified.',
        ]);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->from($managementUrl)
            ->post($rejectUrl, ['reason' => 'Incomplete documentation.'])
            ->assertRedirect($managementUrl)
            ->assertSessionHas('success');

        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'approval_status' => 'rejected',
            'rejection_reason' => 'Incomplete documentation.',
        ]);
        $this->assertDatabaseHas('property_approval_history', [
            'property_id' => $property->id,
            'new_status' => 'rejected',
            'remarks' => 'Incomplete documentation.',
        ]);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($managementUrl)
            ->assertOk()
            ->assertSee($property->title)
            ->assertSee('rejected');
    }

    public function test_only_admin_can_delete_properties_through_service_and_http_route(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');

        $agentProperty = $this->createProperty($admin);
        $assignment = $this->assignProperty($agentProperty, $agent, $admin);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id]);
        $this->get(route('properties.index'))->assertOk();

        try {
            app(PropertyService::class)->delete($agentProperty->id);
            $this->fail('An Agent must not delete a property through the service.');
        } catch (AuthorizationException) {
            $this->assertNotSoftDeleted('properties', ['id' => $agentProperty->id]);
        }

        $this->delete(route('properties.destroy', ['id' => $agentProperty->id]))
            ->assertForbidden();

        $this->assertNotSoftDeleted('properties', ['id' => $agentProperty->id]);
        $this->assertNull($assignment->fresh()->unassigned_at);

        $directDeleteProperty = $this->createProperty($admin);
        $routeDeleteProperty = $this->createProperty($admin);
        $routeDeleteAssignment = $this->assignProperty($routeDeleteProperty, $agent, $admin);
        $managementUrl = route('role.property-management', ['roleSlug' => 'admin']);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id]);
        $this->get($managementUrl)
            ->assertOk()
            ->assertSee('const propertyDeleteUrlTemplate', false)
            ->assertSee(
                'propertyDeleteUrlTemplate.replace("__PROPERTY_ID__", encodeURIComponent(String(propertyId)))',
                false
            )
            ->assertSee('id="propertyDeleteActionForm"', false)
            ->assertSee('name="_method" value="DELETE"', false);
        $this->get(route('properties.index'))->assertOk();

        $this->assertTrue(app(PropertyService::class)->delete($directDeleteProperty->id));
        $this->assertSoftDeleted('properties', ['id' => $directDeleteProperty->id]);

        $this->delete(route('properties.destroy', ['id' => $routeDeleteProperty->id]))
            ->assertRedirect($managementUrl);

        $this->assertSoftDeleted('properties', ['id' => $routeDeleteProperty->id]);
        $this->assertNotNull($routeDeleteAssignment->fresh()->unassigned_at);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($managementUrl)
            ->assertOk()
            ->assertDontSee($routeDeleteProperty->title);
    }

    public function test_property_assignment_link_is_limited_to_active_admin_context(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        [$customer, $customerRole] = $this->createUserWithRoles('Customer');
        $property = $this->createProperty($admin);
        $assignmentUrl = route('properties.assign', ['id' => $property->id]);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('properties.index'))
            ->assertOk()
            ->assertSee($assignmentUrl, false);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get(route('properties.index'))
            ->assertOk()
            ->assertDontSee($assignmentUrl, false);

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $customerRole->id])
            ->get(route('properties.index'))
            ->assertForbidden();

        foreach ([[$agent, $agentRole], [$customer, $customerRole]] as [$user, $role]) {
            $this->actingAs($user)
                ->withSession(['active_role_id' => $role->id])
                ->get($assignmentUrl)
                ->assertForbidden();

            $this->actingAs($user)
                ->withSession(['active_role_id' => $role->id])
                ->post(route('properties.assign.store', ['id' => $property->id]), [
                    'agent_id' => $agent->id,
                ])
                ->assertForbidden();
        }
    }

    public function test_admin_can_assign_and_reassign_agent_from_property_management(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        [$firstAgent] = $this->createUserWithRoles('Agent');
        [$secondAgent] = $this->createUserWithRoles('Agent');
        $property = $this->createProperty($admin);
        $assignUrl = route('properties.assign', ['id' => $property->id]);
        $assignStoreUrl = route('properties.assign.store', ['id' => $property->id]);
        $managementUrl = route('role.property-management', ['roleSlug' => 'admin']);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($managementUrl)
            ->assertOk()
            ->assertSee('const propertyAssignmentUrlTemplate', false)
            ->assertSee(
                'propertyAssignmentUrlTemplate.replace("__PROPERTY_ID__", encodeURIComponent(String(p.id)))',
                false
            )
            ->assertDontSee('reassignAgent', false);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($assignUrl)
            ->assertOk()
            ->assertSee($assignStoreUrl, false)
            ->assertSee($firstAgent->email);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->from($assignUrl)
            ->post($assignStoreUrl, ['agent_id' => 'not-an-agent-id'])
            ->assertRedirect($assignUrl)
            ->assertSessionHasErrors(['agent_id']);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->post($assignStoreUrl, ['agent_id' => $firstAgent->id])
            ->assertRedirect($managementUrl)
            ->assertSessionHas('success');

        $firstAssignment = PropertyAssignment::query()
            ->where('property_id', $property->id)
            ->where('agent_id', $firstAgent->id)
            ->firstOrFail();
        $this->assertNull($firstAssignment->unassigned_at);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($managementUrl)
            ->assertOk()
            ->assertSee($firstAgent->name);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->post($assignStoreUrl, ['agent_id' => $secondAgent->id])
            ->assertRedirect($managementUrl)
            ->assertSessionHas('success');

        $this->assertNotNull($firstAssignment->fresh()->unassigned_at);
        $this->assertDatabaseHas('property_assignments', [
            'property_id' => $property->id,
            'agent_id' => $secondAgent->id,
            'unassigned_at' => null,
        ]);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($managementUrl)
            ->assertOk()
            ->assertSee($secondAgent->name);
    }

    public function test_admin_can_edit_a_property_created_by_another_user(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        [$creator] = $this->createUserWithRoles('Agent');
        $property = $this->createProperty($creator);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.property-management', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee('const propertyEditUrlTemplate', false)
            ->assertSee(
                'propertyEditUrlTemplate.replace("__PROPERTY_ID__", encodeURIComponent(String(p.id)))',
                false
            );

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('properties.edit', ['id' => $property->id]))
            ->assertOk()
            ->assertSee(route('properties.update', ['id' => $property->id]), false)
            ->assertSee('name="_method" value="PUT"', false);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->from(route('properties.edit', ['id' => $property->id]))
            ->put(route('properties.update', ['id' => $property->id]), array_merge(
                $this->updatePayload($property),
                ['title' => '']
            ))
            ->assertRedirect(route('properties.edit', ['id' => $property->id]))
            ->assertSessionHasErrors(['title']);

        $this->assertSame($property->title, $property->fresh()->title);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('properties.update', ['id' => $property->id]), $this->updatePayload($property))
            ->assertRedirect(route('role.property-management', ['roleSlug' => 'admin']));

        $updatedTitle = $this->updatePayload($property)['title'];
        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'title' => $updatedTitle,
        ]);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.property-management', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee($updatedTitle);
    }

    public function test_active_agent_cannot_access_a_property_they_created_without_an_assignment(): void
    {
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        $property = $this->createProperty($agent);

        $this->assertAgentEditDenied($agent, $agentRole, $property);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get(route('properties.show', ['id' => $property->id]))
            ->assertForbidden();

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get(route('properties.image', ['id' => $property->id]))
            ->assertForbidden();

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->delete(route('properties.image.destroy', ['id' => $property->id]))
            ->assertForbidden();

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->post(route('properties.listings.store', ['propertyId' => $property->id]), [])
            ->assertForbidden();

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get(route('role.property-management', ['roleSlug' => 'agent']))
            ->assertDontSee($property->title);
    }

    public function test_active_agent_can_edit_a_property_with_their_active_assignment(): void
    {
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        [$creator] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($creator);
        $this->assignProperty($property, $agent, $creator);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get(route('properties.edit', ['id' => $property->id]))
            ->assertOk();

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->put(route('properties.update', ['id' => $property->id]), $this->updatePayload($property))
            ->assertRedirect();
    }

    public function test_active_agent_cannot_edit_another_agents_unassigned_property(): void
    {
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        [$creator] = $this->createUserWithRoles('Agent');
        $property = $this->createProperty($creator);

        $this->assertAgentEditDenied($agent, $agentRole, $property);
    }

    public function test_active_agent_cannot_edit_a_property_assigned_to_another_agent(): void
    {
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        [$creator] = $this->createUserWithRoles('Admin');
        [$assignedAgent] = $this->createUserWithRoles('Agent');
        $property = $this->createProperty($creator);
        $this->assignProperty($property, $assignedAgent, $creator);

        $this->assertAgentEditDenied($agent, $agentRole, $property);
    }

    public function test_agent_role_does_not_grant_edit_access_when_another_role_is_active(): void
    {
        [$agent, $agentRole, $customerRole] = $this->createUserWithRoles('Agent', 'Customer');
        [$creator] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($creator);
        $this->assignProperty($property, $agent, $creator);

        $this->assertAgentEditDenied($agent, $customerRole, $property);
    }

    public function test_only_an_assigned_agent_can_update_listing_status_with_existing_validation(): void
    {
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        [$admin] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($agent);
        $listing = $property->listings()->create([
            'purpose' => 'sale',
            'price' => 100000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->put(route('properties.listings.update', [
                'propertyId' => $property->id,
                'listingId' => $listing->id,
            ]), [
                'listing_status' => 'sold',
            ])
            ->assertForbidden();

        $this->assignProperty($property, $agent, $admin);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->put(route('properties.listings.update', [
                'propertyId' => $property->id,
                'listingId' => $listing->id,
            ]), [
                'listing_status' => 'sold',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('property_listings', [
            'id' => $listing->id,
            'listing_status' => 'sold',
        ]);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->put(route('properties.listings.update', [
                'propertyId' => $property->id,
                'listingId' => $listing->id,
            ]), [
                'listing_status' => 'unlisted',
            ])
            ->assertSessionHasErrors(['listing_status']);
    }

    public function test_agent_management_search_filters_and_pagination_use_only_active_assignments(): void
    {
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        [$otherAgent] = $this->createUserWithRoles('Agent');
        [$admin] = $this->createUserWithRoles('Admin');

        $createdUnassigned = $this->createProperty($agent);
        $createdUnassigned->update(['title' => 'Scoped Portfolio Created Without Assignment']);
        $createdUnassigned->listings()->create([
            'purpose' => 'sale',
            'price' => 90000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);

        $assignedElsewhere = $this->createProperty($otherAgent);
        $assignedElsewhere->update(['title' => 'Scoped Portfolio Assigned Elsewhere']);
        $assignedElsewhere->listings()->create([
            'purpose' => 'sale',
            'price' => 95000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);
        $this->assignProperty($assignedElsewhere, $otherAgent, $admin);

        $historical = $this->createProperty($otherAgent);
        $historical->update(['title' => 'Scoped Portfolio Historical Assignment']);
        $historical->listings()->create([
            'purpose' => 'sale',
            'price' => 97000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);
        $historicalAssignment = $this->assignProperty($historical, $agent, $admin);
        $historicalAssignment->update(['unassigned_at' => now()]);

        $matchingProperties = [];

        for ($i = 1; $i <= 9; $i++) {
            $property = $this->createProperty($otherAgent);
            $property->update(['title' => 'Scoped Portfolio '.$i]);
            $property->listings()->create([
                'purpose' => 'sale',
                'price' => 100000 + $i,
                'currency' => 'MMK',
                'listing_status' => 'available',
            ]);
            $this->assignProperty($property, $agent, $admin);
            $matchingProperties[] = $property;
        }

        $response = $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get(route('role.property-management', [
                'roleSlug' => 'agent',
                'search' => 'Scoped Portfolio',
                'approval_status' => 'Pending Approval',
                'listing_status' => 'Available',
                'per_page' => 8,
                'page' => 2,
            ]))
            ->assertOk();

        $paginator = $response->viewData('properties');
        $this->assertSame(9, $paginator->total());
        $this->assertSame(2, $paginator->currentPage());
        $this->assertCount(1, $paginator->getCollection());
        $this->assertContains(
            $paginator->getCollection()->first()->id,
            array_map(fn (Property $property) => $property->id, $matchingProperties)
        );

        parse_str((string) parse_url($paginator->url(1), PHP_URL_QUERY), $query);
        $this->assertSame('Scoped Portfolio', $query['search'] ?? null);
        $this->assertSame('Pending Approval', $query['approval_status'] ?? null);
        $this->assertSame('Available', $query['listing_status'] ?? null);
        $this->assertSame('8', $query['per_page'] ?? null);
    }

    public function test_agent_index_cache_is_isolated_and_assignment_changes_apply_immediately(): void
    {
        [$agentA, $agentARole] = $this->createUserWithRoles('Agent');
        [$agentB, $agentBRole] = $this->createUserWithRoles('Agent');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');

        $propertyA = $this->createProperty($admin);
        $propertyB = $this->createProperty($admin);
        $this->assignProperty($propertyA, $agentA, $admin);
        $this->assignProperty($propertyB, $agentB, $admin);

        $this->actingAs($agentA)
            ->withSession(['active_role_id' => $agentARole->id])
            ->get(route('properties.index'))
            ->assertOk()
            ->assertSee($propertyA->title)
            ->assertDontSee($propertyB->title);

        $this->actingAs($agentB)
            ->withSession(['active_role_id' => $agentBRole->id])
            ->get(route('properties.index'))
            ->assertOk()
            ->assertSee($propertyB->title)
            ->assertDontSee($propertyA->title);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->delete(route('properties.assign.destroy', ['id' => $propertyA->id]))
            ->assertRedirect();

        $this->actingAs($agentA)
            ->withSession(['active_role_id' => $agentARole->id])
            ->get(route('properties.index'))
            ->assertOk()
            ->assertDontSee($propertyA->title);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->post(route('properties.assign.store', ['id' => $propertyA->id]), [
                'agent_id' => $agentB->id,
            ])
            ->assertRedirect();

        $this->actingAs($agentA)
            ->withSession(['active_role_id' => $agentARole->id])
            ->get(route('properties.index'))
            ->assertOk()
            ->assertDontSee($propertyA->title);

        $this->actingAs($agentB)
            ->withSession(['active_role_id' => $agentBRole->id])
            ->get(route('properties.index'))
            ->assertOk()
            ->assertSee($propertyA->title)
            ->assertSee($propertyB->title);

        $this->actingAs($agentA)
            ->withSession(['active_role_id' => $agentARole->id])
            ->get(route('properties.show', ['id' => $propertyA->id]))
            ->assertForbidden();

        $this->actingAs($agentB)
            ->withSession(['active_role_id' => $agentBRole->id])
            ->get(route('properties.show', ['id' => $propertyA->id]))
            ->assertOk();
    }

    public function test_agent_dashboard_counts_and_recent_properties_require_active_assignment(): void
    {
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        [$admin] = $this->createUserWithRoles('Admin');
        [$otherAgent] = $this->createUserWithRoles('Agent');

        $assigned = $this->createProperty($admin);
        $createdButUnassigned = $this->createProperty($agent);
        $assignedElsewhere = $this->createProperty($admin);
        $this->assignProperty($assigned, $agent, $admin);
        $this->assignProperty($assignedElsewhere, $otherAgent, $admin);
        $systemPropertyPermission = Permission::query()->firstOrCreate([
            'name' => AdminDashboardAccess::SYSTEM_ADMIN_PERMISSION,
            'guard_name' => 'web',
        ]);
        $agentRole->givePermissionTo($systemPropertyPermission);

        $response = $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get(route('role.dashboard', ['roleSlug' => 'agent']))
            ->assertOk();

        $stats = collect($response->viewData('stats'))->keyBy('label');
        $this->assertSame(1, $stats['My Properties']['value']);
        $this->assertSame(1, $stats['Pending Approval']['value']);
        $recentProperties = $response->viewData('recentProperties');
        $this->assertSame([$assigned->id], $recentProperties->pluck('id')->all());
        $response->assertSee($assigned->title)
            ->assertDontSee($createdButUnassigned->title)
            ->assertDontSee($assignedElsewhere->title);
    }

    public function test_admin_management_still_includes_assigned_and_unassigned_properties(): void
    {
        [$agent] = $this->createUserWithRoles('Agent');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $unassigned = $this->createProperty($agent);
        $assigned = $this->createProperty($agent);
        $this->assignProperty($assigned, $agent, $admin);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.property-management', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee($unassigned->title)
            ->assertSee($assigned->title);
    }

    private function assertAgentEditDenied(User $agent, Role $activeRole, Property $property): void
    {
        $this->actingAs($agent)
            ->withSession(['active_role_id' => $activeRole->id])
            ->get(route('properties.show', ['id' => $property->id]))
            ->assertForbidden();

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $activeRole->id])
            ->get(route('properties.edit', ['id' => $property->id]))
            ->assertForbidden();

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $activeRole->id])
            ->get(route('properties.image', ['id' => $property->id]))
            ->assertForbidden();

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $activeRole->id])
            ->put(route('properties.update', ['id' => $property->id]), $this->updatePayload($property))
            ->assertForbidden();
    }

    private function createProperty(User $creator): Property
    {
        $payload = $this->validPayload();
        $suffix = Str::lower(Str::random(8));

        return Property::create([
            'category_id' => $payload['category_id'],
            'owner_id' => $payload['owner_id'],
            'created_by' => $creator->id,
            'property_code' => 'EDIT-'.strtoupper($suffix),
            'title' => 'Edit target '.$suffix,
            'slug' => 'edit-target-'.$suffix,
            'description' => $payload['description'],
            'garage_spaces' => $payload['garage_spaces'],
            'address_id' => $payload['address_id'],
            'approval_status' => 'pending',
        ]);
    }

    private function assignProperty(Property $property, User $agent, User $assigner): PropertyAssignment
    {
        return PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => $assigner->id,
            'assigned_at' => now(),
        ]);
    }

    private function updatePayload(Property $property): array
    {
        return [
            'category_id' => $property->category_id,
            'owner_id' => $property->owner_id,
            'title' => 'Updated '.$property->title,
            'description' => 'Updated property description.',
            'garage_spaces' => $property->garage_spaces,
            'address_id' => $property->address_id,
        ];
    }

    private function createUserWithRoles(string ...$roleNames): array
    {
        $roles = collect($roleNames)->map(fn (string $name) => Role::query()->firstOrCreate([
            'name' => $name,
            'guard_name' => 'web',
        ]));
        $user = User::factory()->create();
        $user->assignRole($roles);

        return [$user, ...$roles->all()];
    }

    private function validPayload(): array
    {
        $suffix = Str::lower(Str::random(8));
        $category = PropertyCategory::create([
            'name' => 'Residence '.$suffix,
            'slug' => 'residence-'.$suffix,
            'is_active' => true,
        ]);
        $owner = PropertyOwner::create(['name' => 'Owner '.$suffix]);

        return [
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'title' => 'Residence '.$suffix,
            'description' => 'A residence in the ESTATE LUXE collection.',
            'garage_spaces' => 1,
            'address_id' => $this->createAddress($suffix)->id,
            'purpose' => 'rent',
            'price' => '1234.56',
            'currency' => 'SGD',
            'listing_status' => 'available',
        ];
    }

    private function createAddress(string $suffix): Address
    {
        $country = Country::create(['name' => 'Country '.$suffix]);
        $state = State::create([
            'country_id' => $country->id,
            'name' => 'State '.$suffix,
        ]);
        $district = District::create([
            'state_region_id' => $state->id,
            'name' => 'District '.$suffix,
        ]);
        $township = Township::create([
            'district_id' => $district->id,
            'name' => 'Township '.$suffix,
        ]);
        $ward = Ward::create([
            'township_id' => $township->id,
            'name' => 'Ward '.$suffix,
        ]);

        return Address::create([
            'ward_id' => $ward->id,
            'address_line' => 'No. 12, Golden Avenue, '.Str::headline($suffix),
        ]);
    }
}
