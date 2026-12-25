<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\AgencySetting;
use App\Models\AuditLog;
use App\Models\Country;
use App\Models\District;
use App\Models\Feature;
use App\Models\Media;
use App\Models\Property;
use App\Models\PropertyAssignment;
use App\Models\PropertyCategory;
use App\Models\PropertyOwner;
use App\Models\PropertyType;
use App\Models\Permission;
use App\Models\Role;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\Ward;
use App\Repositories\PropertyRepository;
use App\Services\PropertyListingService;
use App\Services\PropertyService;
use App\Support\AdminDashboardAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

class PropertyCreationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_location_picker_coordinate_inputs_are_editable_and_sync_the_map_marker(): void
    {
        $this->createUserWithRoles('Agent');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.add-property', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee('name="latitude" type="number" step="any" min="-90" max="90"', false)
            ->assertSee('name="longitude" type="number" step="any" min="-180" max="180"', false)
            ->assertSee("latitudeInput.addEventListener('input', syncMarkerFromInputs)", false)
            ->assertSee("longitudeInput.addEventListener('input', syncMarkerFromInputs)", false)
            ->assertSee("lat < -90 || lat > 90 || lng < -180 || lng > 180", false)
            ->assertSee("search.addEventListener('keydown'", false)
            ->assertSee('event.preventDefault();', false)
            ->assertSee("search.dispatchEvent(new Event('input', { bubbles: true }))", false);
    }

    public function test_agent_can_create_property_with_optional_map_coordinates(): void
    {
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        $payload = $this->validPayload();
        $address = Address::query()->findOrFail($payload['address_id']);
        unset($payload['address_id']);
        $payload = array_replace($payload, $this->locationFieldsFor($address), [
            'latitude' => '16.8661000',
            'longitude' => '96.1951000',
        ]);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->post(route('properties.store'), $payload)
            ->assertRedirect();

        $property = Property::query()->where('title', $payload['title'])->firstOrFail();
        $this->assertSame('16.8661000', $property->address->latitude);
        $this->assertSame('96.1951000', $property->address->longitude);
    }

    public function test_property_coordinate_validation_rejects_out_of_range_values(): void
    {
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        $payload = $this->validPayload();
        $address = Address::query()->findOrFail($payload['address_id']);
        unset($payload['address_id']);
        $payload = array_replace($payload, $this->locationFieldsFor($address), [
            'latitude' => '90.01',
            'longitude' => '181',
        ]);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->from(route('role.add-property', ['roleSlug' => 'agent']))
            ->post(route('properties.store'), $payload)
            ->assertSessionHasErrors(['latitude', 'longitude']);
    }

    public function test_property_coordinate_update_persists_values_and_omitted_values_are_preserved(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $address = $property->address;
        $address->update(['latitude' => '16.8000000', 'longitude' => '96.1000000']);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('properties.update', ['id' => $property->id]), array_replace($this->updatePayload($property), [
                'latitude' => '16.8661000',
                'longitude' => '96.1951000',
            ]))
            ->assertRedirect();

        $this->assertSame('16.8661000', $address->fresh()->latitude);
        $this->assertSame('96.1951000', $address->fresh()->longitude);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('properties.update', ['id' => $property->id]), $this->updatePayload($property))
            ->assertRedirect();

        $this->assertSame('16.8661000', $address->fresh()->latitude);
        $this->assertSame('96.1951000', $address->fresh()->longitude);
    }

    public function test_assigned_agent_can_complete_missing_property_coordinates(): void
    {
        [$admin] = $this->createUserWithRoles('Admin');
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        $property = $this->createProperty($admin);
        $this->assignProperty($property, $agent, $admin);

        $this->assertNull($property->address->latitude);
        $this->assertNull($property->address->longitude);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->put(route('properties.update', ['id' => $property->id]), array_replace($this->updatePayload($property), [
                'latitude' => '16.8661000',
                'longitude' => '96.1951000',
            ]))
            ->assertRedirect();

        $this->assertSame('16.8661000', $property->address->fresh()->latitude);
        $this->assertSame('96.1951000', $property->address->fresh()->longitude);
    }

    public function test_blank_coordinate_inputs_preserve_existing_coordinates_unless_explicitly_cleared(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $address = $property->address;
        $address->update(['latitude' => '16.8000000', 'longitude' => '96.1000000']);
        $basePayload = array_replace($this->updatePayload($property), [
            'latitude' => '',
            'longitude' => '',
        ]);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('properties.update', ['id' => $property->id]), $basePayload)
            ->assertRedirect();
        $this->assertSame('16.8000000', $address->fresh()->latitude);
        $this->assertSame('96.1000000', $address->fresh()->longitude);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('properties.update', ['id' => $property->id]), array_replace($basePayload, [
                'coordinates_cleared' => '1',
            ]))
            ->assertRedirect();
        $this->assertNull($address->fresh()->latitude);
        $this->assertNull($address->fresh()->longitude);
    }

    public function test_unassigned_agent_cannot_modify_property_coordinates(): void
    {
        [$admin] = $this->createUserWithRoles('Admin');
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        $property = $this->createProperty($admin);
        $property->address->update(['latitude' => '16.8000000', 'longitude' => '96.1000000']);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->put(route('properties.update', ['id' => $property->id]), array_replace($this->updatePayload($property), [
                'latitude' => '17',
                'longitude' => '97',
            ]))
            ->assertForbidden();

        $this->assertSame('16.8000000', $property->address->fresh()->latitude);
        $this->assertSame('96.1000000', $property->address->fresh()->longitude);
    }

    public function test_public_map_search_applies_type_listing_price_bed_bath_and_location_filters(): void
    {
        [$admin] = $this->createUserWithRoles('Admin');
        $target = $this->createPublicMapProperty($admin, 'Condominium', 'sale', 250000, 3, 2, 'Hlaing');
        $rent = $this->createPublicMapProperty($admin, 'Condominium', 'rent', 250000, 3, 2, 'Hlaing');
        $otherType = $this->createPublicMapProperty($admin, 'Warehouse', 'sale', 250000, 3, 2, 'Hlaing');
        $otherPrice = $this->createPublicMapProperty($admin, 'Condominium', 'sale', 500000, 3, 2, 'Hlaing');
        $otherBedrooms = $this->createPublicMapProperty($admin, 'Condominium', 'sale', 250000, 1, 1, 'Kamayut');

        $baseUrl = route('properties.map.data');
        $this->getJson($baseUrl.'?property_types%5B%5D=Condominium')
            ->assertOk()
            ->assertJsonFragment(['id' => $target->id])
            ->assertJsonMissing(['id' => $otherType->id]);
        $this->getJson($baseUrl.'?purpose=rent')
            ->assertOk()
            ->assertJsonFragment(['id' => $rent->id])
            ->assertJsonMissing(['id' => $target->id]);
        $this->getJson($baseUrl.'?min_price=200000&max_price=300000')
            ->assertOk()
            ->assertJsonFragment(['id' => $target->id])
            ->assertJsonMissing(['id' => $otherPrice->id]);
        $this->getJson($baseUrl.'?bedrooms=3&bathrooms=2')
            ->assertOk()
            ->assertJsonFragment(['id' => $target->id])
            ->assertJsonMissing(['id' => $otherBedrooms->id]);
        $this->getJson($baseUrl.'?location=Hlaing')
            ->assertOk()
            ->assertJsonFragment(['id' => $target->id])
            ->assertJsonMissing(['id' => $otherBedrooms->id]);
    }

    public function test_public_map_combined_filters_and_reset_return_only_publicly_eligible_properties(): void
    {
        [$admin] = $this->createUserWithRoles('Admin');
        $match = $this->createPublicMapProperty($admin, 'Condominium', 'sale', 250000, 3, 2, 'Hlaing');
        $otherEligible = $this->createPublicMapProperty($admin, 'Villa', 'rent', 400000, 4, 3, 'Kamayut');
        $pending = $this->createPublicMapProperty($admin, 'Condominium', 'sale', 250000, 3, 2, 'Hlaing', 'pending');
        $unavailable = $this->createPublicMapProperty($admin, 'Condominium', 'sale', 250000, 3, 2, 'Hlaing', 'approved', 'reserved');
        $invalidCoordinates = $this->createPublicMapProperty($admin, 'Condominium', 'sale', 250000, 3, 2, 'Hlaing', 'approved', 'available', null, null);

        $this->getJson(route('properties.map.data').'?purpose=sale&min_price=200000&max_price=300000&property_types%5B%5D=Condominium&bedrooms=3&bathrooms=2&location=Hlaing&north=17&south=16&east=97&west=95')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $match->id)
            ->assertJsonPath('0.property_type', 'Condominium')
            ->assertJsonPath('0.purpose', 'sale')
            ->assertJsonPath('0.bedrooms', 3)
            ->assertJsonPath('0.bathrooms', '2.0')
            ->assertJsonPath('0.detail_url', route('role.properties.show', ['roleSlug' => 'customer', 'property' => $match->id]));

        $this->getJson(route('properties.map.data'))
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonFragment(['id' => $match->id])
            ->assertJsonFragment(['id' => $otherEligible->id])
            ->assertJsonMissing(['id' => $pending->id])
            ->assertJsonMissing(['id' => $unavailable->id])
            ->assertJsonMissing(['id' => $invalidCoordinates->id]);
    }

    public function test_public_map_bounds_include_all_four_edges_and_exclude_outside_properties(): void
    {
        [$admin] = $this->createUserWithRoles('Admin');
        $inside = $this->createPublicMapProperty($admin, 'Condominium', 'sale', 250000, 3, 2, 'Hlaing', 'approved', 'available', '15', '95');
        $northEdge = $this->createPublicMapProperty($admin, 'Condominium', 'sale', 250000, 3, 2, 'Hlaing', 'approved', 'available', '20', '95');
        $southEdge = $this->createPublicMapProperty($admin, 'Condominium', 'sale', 250000, 3, 2, 'Hlaing', 'approved', 'available', '10', '95');
        $eastEdge = $this->createPublicMapProperty($admin, 'Condominium', 'sale', 250000, 3, 2, 'Hlaing', 'approved', 'available', '15', '100');
        $westEdge = $this->createPublicMapProperty($admin, 'Condominium', 'sale', 250000, 3, 2, 'Hlaing', 'approved', 'available', '15', '90');
        $northOutside = $this->createPublicMapProperty($admin, 'Condominium', 'sale', 250000, 3, 2, 'Hlaing', 'approved', 'available', '20.0001', '95');
        $southOutside = $this->createPublicMapProperty($admin, 'Condominium', 'sale', 250000, 3, 2, 'Hlaing', 'approved', 'available', '9.9999', '95');
        $eastOutside = $this->createPublicMapProperty($admin, 'Condominium', 'sale', 250000, 3, 2, 'Hlaing', 'approved', 'available', '15', '100.0001');
        $westOutside = $this->createPublicMapProperty($admin, 'Condominium', 'sale', 250000, 3, 2, 'Hlaing', 'approved', 'available', '15', '89.9999');

        $response = $this->getJson(route('properties.map.data').'?north=20&south=10&east=100&west=90');

        $response->assertOk()->assertJsonCount(5);
        foreach ([$inside, $northEdge, $southEdge, $eastEdge, $westEdge] as $property) {
            $response->assertJsonFragment(['id' => $property->id]);
        }
        foreach ([$northOutside, $southOutside, $eastOutside, $westOutside] as $property) {
            $response->assertJsonMissing(['id' => $property->id]);
        }
    }

    public function test_public_map_bounds_support_crossing_the_international_date_line(): void
    {
        [$admin] = $this->createUserWithRoles('Admin');
        $insideEast = $this->createPublicMapProperty($admin, 'Condominium', 'sale', 250000, 3, 2, 'Hlaing', 'approved', 'available', '15', '179.5');
        $insideWest = $this->createPublicMapProperty($admin, 'Condominium', 'sale', 250000, 3, 2, 'Hlaing', 'approved', 'available', '15', '-179.5');
        $outside = $this->createPublicMapProperty($admin, 'Condominium', 'sale', 250000, 3, 2, 'Hlaing', 'approved', 'available', '15', '0');

        $this->getJson(route('properties.map.data').'?north=20&south=10&east=-170&west=170')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonFragment(['id' => $insideEast->id])
            ->assertJsonFragment(['id' => $insideWest->id])
            ->assertJsonMissing(['id' => $outside->id]);
    }

    public function test_public_map_search_rejects_invalid_filter_values(): void
    {
        $this->getJson(route('properties.map.data').'?min_price=300000&max_price=200000')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['max_price']);

        $this->getJson(route('properties.map.data').'?bedrooms=999')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['bedrooms']);

        $this->getJson(route('properties.map.data').'?north=91&south=0&east=181&west=90')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['north', 'east']);

        $this->getJson(route('properties.map.data').'?north=17')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['south', 'east', 'west']);

        $this->getJson(route('properties.map.data').'?north=20&south=10&east=100&west=90')
            ->assertOk()
            ->assertJsonCount(0);
    }

    public function test_active_features_render_in_the_add_form_and_are_saved_with_the_property(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $this->createUserWithRoles('Agent');
        $feature = Feature::query()->create([
            'name' => 'EV Charging',
            'description' => 'Dedicated electric vehicle charging.',
            'is_active' => true,
        ]);
        $addPropertyUrl = route('role.add-property', ['roleSlug' => 'admin']);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($addPropertyUrl)
            ->assertOk()
            ->assertSee('name="features[]"', false)
            ->assertSee('value="'.$feature->id.'"', false)
            ->assertSee('EV Charging');

        $payload = $this->validPayload();
        $payload['features'] = [$feature->id];

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->post(route('properties.store'), $payload)
            ->assertRedirect(route('role.property-management', ['roleSlug' => 'admin']));

        $property = Property::query()->where('title', $payload['title'])->firstOrFail();
        $this->assertDatabaseHas('property_features', [
            'property_id' => $property->id,
            'feature_id' => $feature->id,
        ]);
    }

    public function test_agent_creation_uses_server_controlled_values_and_listing_details(): void
    {
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        $payload = $this->validPayload();
        $existingAddress = Address::query()->findOrFail($payload['address_id']);
        $addressCount = Address::count();
        unset($payload['address_id']);
        $payload = array_replace(
            $payload,
            $this->locationFieldsFor($existingAddress),
            ['address_line' => 'Agent-entered address']
        );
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
        $createdAddress = Address::query()->findOrFail($property->address_id);
        $this->assertSame($agent->id, $property->created_by);
        $this->assertSame('pending', $property->approval_status);
        $this->assertNotSame('CLIENT-SUPPLIED-CODE', $property->property_code);
        $this->assertNotSame('client-supplied-slug', $property->slug);
        $this->assertSame($addressCount + 1, Address::count());
        $this->assertSame($existingAddress->ward_id, $createdAddress->ward_id);
        $this->assertSame('Agent-entered address', $createdAddress->address_line);
        $this->assertDatabaseHas('property_listings', [
            'property_id' => $property->id,
            'purpose' => 'rent',
            'price' => '1234.56',
            'currency' => 'SGD',
            'listing_status' => 'available',
        ]);
        $this->assertDatabaseHas('property_assignments', [
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => $agent->id,
            'unassigned_at' => null,
        ]);
    }

    public function test_agent_uses_the_shared_property_form_with_locked_self_assignment(): void
    {
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        [$otherAgent] = $this->createUserWithRoles('Agent');
        $sharedFormUrl = route('role.add-property', ['roleSlug' => 'agent']);

        $response = $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get($sharedFormUrl)
            ->assertOk()
            ->assertSee('id="add-property-form"', false)
            ->assertSee('id="assigned-agent-display"', false)
            ->assertSee($agent->name)
            ->assertSee('This property will be assigned to your Agent account and cannot be changed.')
            ->assertSee('id="country_id"', false)
            ->assertSee('name="country_id"', false)
            ->assertSee('id="ward_id"', false)
            ->assertSee('<details', false)
            ->assertSee('<summary', false)
            ->assertDontSee('name="address_id"', false)
            ->assertDontSee('name="agent_id"', false)
            ->assertDontSee('agent_search', false)
            ->assertDontSee($otherAgent->name);

        preg_match('/<details\b[^>]*>/i', $response->getContent(), $detailsElement);
        $this->assertNotEmpty($detailsElement);
        $this->assertStringNotContainsString('open', $detailsElement[0]);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get(route('properties.create'))
            ->assertOk()
            ->assertSee('id="add-property-form"', false)
            ->assertSee('id="assigned-agent-display"', false)
            ->assertDontSee('name="agent_id"', false);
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
            ->assertSee('value="SGD" data-prefix="S$" selected', false)
            ->assertSee('name="listing_status" value="available"', false);
    }

    public function test_new_property_forms_default_to_agency_currency_and_allow_an_alternative(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $this->createUserWithRoles('Agent');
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
            ->assertSee('name="image"', false)
            ->assertSee('<option value="USD" selected>USD ($)</option>', false)
            ->assertSee('value="SGD"', false);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.add-property', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee('name="is_featured"', false)
            ->assertSee('<option value="USD" data-prefix="$" selected>USD ($)</option>', false)
            ->assertSee('id="currency-prefix"', false)
            ->assertSee('data-prefix="$"', false)
            ->assertSee("currencySelect.addEventListener('change', updateCurrencyPrefix);", false)
            ->assertSee('currencyPrefix.textContent = prefix;', false)
            ->assertSee('value="MMK" data-prefix="Ks"', false)
            ->assertSee('value="THB" data-prefix="฿"', false)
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

    public function test_admin_property_form_lists_active_agents_from_user_accounts(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        [$firstAgent] = $this->createUserWithRoles('Agent');
        [$secondAgent] = $this->createUserWithRoles('Agent');
        [$inactiveAgent] = $this->createUserWithRoles('Agent');
        $nonAgent = User::factory()->create(['name' => 'Not an Agent']);

        $firstAgent->forceFill([
            'name' => 'Database Agent One',
            'email' => 'agent-one@example.test',
            'is_active' => true,
        ])->save();
        $secondAgent->forceFill([
            'name' => 'Database Agent Two',
            'email' => 'agent-two@example.test',
            'is_active' => true,
        ])->save();
        $inactiveAgent->forceFill([
            'name' => 'Inactive Agent',
            'is_active' => false,
        ])->save();

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.add-property', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee('id="agent_id" name="agent_id"', false)
            ->assertSee('Database Agent One')
            ->assertSee('agent-one@example.test')
            ->assertSee('Database Agent Two')
            ->assertSee('agent-two@example.test')
            ->assertDontSee('Inactive Agent')
            ->assertDontSee($nonAgent->name)
            ->assertDontSee('Nandar Khin');
    }

    public function test_admin_can_assign_an_agent_when_creating_a_property(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        [$agent] = $this->createUserWithRoles('Agent');
        $payload = array_merge($this->validPayload(), ['agent_id' => $agent->id]);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->post(route('properties.store'), $payload)
            ->assertRedirect(route('role.property-management', ['roleSlug' => 'admin']));

        $property = Property::query()->where('title', $payload['title'])->firstOrFail();

        $this->assertDatabaseHas('property_assignments', [
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'unassigned_at' => null,
        ]);
        $this->assertSame(1, AuditLog::query()
            ->where('auditable_type', $property->getMorphClass())
            ->where('auditable_id', $property->getKey())
            ->count());
        $createdLog = AuditLog::query()
            ->where('auditable_type', $property->getMorphClass())
            ->where('auditable_id', $property->getKey())
            ->where('action', 'property.created')
            ->firstOrFail();
        $this->assertSame($agent->id, $createdLog->new_values['assigned_agent_id']);
    }

    public function test_agent_cannot_assign_an_agent_when_creating_a_property(): void
    {
        [$creator, $agentRole] = $this->createUserWithRoles('Agent');
        [$selectedAgent] = $this->createUserWithRoles('Agent');
        $payload = array_merge($this->validPayload(), ['agent_id' => $selectedAgent->id]);

        $this->actingAs($creator)
            ->withSession(['active_role_id' => $agentRole->id])
            ->from(route('properties.create'))
            ->post(route('properties.store'), $payload)
            ->assertRedirect(route('properties.create'))
            ->assertSessionHasErrors('agent_id');

        $this->assertDatabaseMissing('properties', [
            'title' => $payload['title'],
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

    public function test_admin_can_create_a_property_type_and_save_it_with_a_property(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $this->createUserWithRoles('Agent');
        $payload = $this->validPayload();
        $category = PropertyCategory::query()->findOrFail($payload['category_id']);
        $managementUrl = route('role.property-management', ['roleSlug' => 'admin']);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($managementUrl)
            ->assertOk()
            ->assertSee('Add Property Type')
            ->assertSee('id="propertyTypeModal"', false);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->from($managementUrl)
            ->post(route('property-types.store'), [
                'property_type_category_id' => $category->id,
                'property_type_name' => 'Garden Flat',
                'property_type_description' => 'A residence with a private garden.',
            ])
            ->assertRedirect($managementUrl)
            ->assertSessionHas('success', 'Property type created.');

        $propertyType = PropertyType::query()
            ->where('property_category_id', $category->id)
            ->where('name', 'Garden Flat')
            ->firstOrFail();

        $addPropertyUrl = route('role.add-property', ['roleSlug' => 'admin']);
        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($addPropertyUrl)
            ->assertOk()
            ->assertSee('name="property_type_id"', false)
            ->assertSee('value="'.$propertyType->id.'"', false)
            ->assertSee('Garden Flat');

        $payload['property_type_id'] = $propertyType->id;
        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->post(route('properties.store'), $payload)
            ->assertRedirect($managementUrl);

        $property = Property::query()->where('title', $payload['title'])->firstOrFail();
        $this->assertSame($propertyType->id, $property->property_type_id);
        $this->assertSame('Garden Flat', $property->propertyType->name);
    }

    public function test_property_type_must_belong_to_the_selected_category(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $payload = $this->validPayload();
        $otherCategory = PropertyCategory::query()->create([
            'name' => 'Other Category',
            'slug' => 'other-category',
            'is_active' => true,
        ]);
        $propertyType = PropertyType::query()->create([
            'property_category_id' => $otherCategory->id,
            'name' => 'Other Type',
            'slug' => 'other-type',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->from(route('role.add-property', ['roleSlug' => 'admin']))
            ->post(route('properties.store'), array_merge($payload, [
                'property_type_id' => $propertyType->id,
            ]))
            ->assertSessionHasErrors(['property_type_id']);

        $this->assertDatabaseMissing('properties', ['title' => $payload['title']]);
    }

    public function test_admin_inline_address_requires_a_valid_geographic_hierarchy(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $firstAddress = $this->createAddress(Str::lower(Str::random(8)));
        $secondAddress = $this->createAddress(Str::lower(Str::random(8)));
        $firstLocation = $this->locationFieldsFor($firstAddress);
        $secondLocation = $this->locationFieldsFor($secondAddress);
        $payload = $this->validPayload();
        unset($payload['address_id']);
        $payload['address_line'] = 'Admin-entered address';
        $validInlinePayload = array_replace($payload, $firstLocation);
        $formUrl = route('role.add-property', ['roleSlug' => 'admin']);
        $addressCount = Address::count();
        $propertyCount = Property::count();

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->from($formUrl)
            ->post(route('properties.store'), $payload)
            ->assertSessionHasErrors([
                'country_id',
                'state_id',
                'district_id',
                'township_id',
                'ward_id',
            ]);
        $this->assertSame($addressCount, Address::count());

        $cases = [
            [['country_id' => $secondLocation['country_id']], 'state_id'],
            [['district_id' => $secondLocation['district_id']], 'district_id'],
            [['township_id' => $secondLocation['township_id']], 'township_id'],
            [['ward_id' => $secondLocation['ward_id']], 'ward_id'],
        ];

        foreach ($cases as [$overrides, $expectedError]) {
            $this->actingAs($admin)
                ->withSession(['active_role_id' => $adminRole->id])
                ->from($formUrl)
                ->post(route('properties.store'), array_replace($validInlinePayload, $overrides))
                ->assertSessionHasErrors([$expectedError]);
        }

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->from($formUrl)
            ->post(route('properties.store'), array_replace($validInlinePayload, [
                'address_id' => $firstAddress->id,
            ]))
            ->assertSessionHasErrors(['address_id']);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->from($formUrl)
            ->post(route('properties.store'), array_replace($validInlinePayload, [
                'block' => str_repeat('x', 101),
            ]))
            ->assertSessionHasErrors(['block']);

        $this->assertSame($addressCount, Address::count());
        $this->assertSame($propertyCount, Property::count());
    }

    public function test_admin_inline_address_update_persists_optional_fields_at_column_limits(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $location = $this->locationFieldsFor($property->address);
        $payload = array_replace(
            $this->updatePayload($property),
            $location,
            [
                'address_mode' => 'new',
                'block' => str_repeat('B', 100),
                'building_name' => str_repeat('N', 150),
                'house_number' => str_repeat('4', 50),
                'street_name' => str_repeat('S', 150),
                'unit' => str_repeat('U', 50),
                'address_line' => str_repeat('A', 255),
                'postal_code' => str_repeat('1', 20),
            ]
        );
        unset($payload['address_id']);

        $addressCount = Address::count();
        $propertyAddressId = $property->address_id;

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('properties.update', ['id' => $property->id]), $payload)
            ->assertRedirect(route('role.property-management', ['roleSlug' => 'admin']));

        $updatedProperty = $property->fresh();
        $address = Address::query()->findOrFail($updatedProperty->address_id);

        $this->assertSame($addressCount + 1, Address::count());
        $this->assertNotSame($propertyAddressId, $updatedProperty->address_id);
        $this->assertSame(str_repeat('B', 100), $address->block);
        $this->assertSame(str_repeat('N', 150), $address->building_name);
        $this->assertSame(str_repeat('4', 50), $address->house_number);
        $this->assertSame(str_repeat('S', 150), $address->street_name);
        $this->assertSame(str_repeat('U', 50), $address->unit);
        $this->assertSame(str_repeat('A', 255), $address->address_line);
        $this->assertSame(str_repeat('1', 20), $address->postal_code);
    }

    public function test_admin_inline_address_update_rejects_invalid_hierarchy_and_mixed_modes(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $otherAddress = $this->createAddress(Str::lower(Str::random(8)));
        $location = $this->locationFieldsFor($property->address);
        $otherLocation = $this->locationFieldsFor($otherAddress);
        $payload = array_replace($this->updatePayload($property), $location, [
            'address_mode' => 'new',
            'address_line' => 'New inline address',
        ]);
        unset($payload['address_id']);
        $saleEditUrl = route('properties.edit', [
            'id' => $property->id,
            'listing_id' => $listing->id,
        ]);
        $rentEditUrl = route('properties.edit', [
            'id' => $property->id,
            'listing_id' => $rentListing->id,
        ]);
        $addressCount = Address::count();
        $propertyAddressId = $property->address_id;

        $cases = [
            [['country_id' => $otherLocation['country_id']], 'state_id'],
            [['district_id' => $otherLocation['district_id']], 'district_id'],
            [['township_id' => $otherLocation['township_id']], 'township_id'],
            [['ward_id' => $otherLocation['ward_id']], 'ward_id'],
        ];

        foreach ($cases as [$overrides, $expectedError]) {
            $this->actingAs($admin)
                ->withSession(['active_role_id' => $adminRole->id])
                ->from($editUrl)
                ->put(route('properties.update', ['id' => $property->id]), array_replace($payload, $overrides))
                ->assertSessionHasErrors([$expectedError]);
        }

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->from($editUrl)
            ->put(route('properties.update', ['id' => $property->id]), array_replace($payload, [
                'address_id' => $propertyAddressId,
            ]))
            ->assertSessionHasErrors(['address_id']);

        $existingModeWithInlineFields = array_replace(
            $this->updatePayload($property),
            $location,
            ['address_mode' => 'existing']
        );
        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->from($editUrl)
            ->put(route('properties.update', ['id' => $property->id]), $existingModeWithInlineFields)
            ->assertSessionHasErrors(['address_mode', 'country_id', 'ward_id']);

        $missingAddressMode = $this->updatePayload($property);
        unset($missingAddressMode['address_id']);
        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->from($editUrl)
            ->put(route('properties.update', ['id' => $property->id]), $missingAddressMode)
            ->assertSessionHasErrors(['address_id']);

        $this->assertSame($propertyAddressId, $property->fresh()->address_id);
        $this->assertSame($addressCount, Address::count());
    }

    public function test_admin_inline_address_update_enforces_optional_field_column_lengths(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $location = $this->locationFieldsFor($property->address);
        $basePayload = array_replace($this->updatePayload($property), $location, [
            'address_mode' => 'new',
        ]);
        unset($basePayload['address_id']);

        $limits = [
            'block' => 100,
            'building_name' => 150,
            'house_number' => 50,
            'street_name' => 150,
            'unit' => 50,
            'address_line' => 255,
            'postal_code' => 20,
        ];

        foreach ($limits as $field => $maxLength) {
            $this->actingAs($admin)
                ->withSession(['active_role_id' => $adminRole->id])
                ->from(route('properties.edit', ['id' => $property->id]))
                ->put(route('properties.update', ['id' => $property->id]), array_replace($basePayload, [
                    $field => str_repeat('x', $maxLength + 1),
                ]))
                ->assertSessionHasErrors([$field]);
        }
    }

    public function test_agent_keeps_existing_address_update_and_cannot_use_inline_address_mode(): void
    {
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        [$admin] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $this->assignProperty($property, $agent, $admin);
        $location = $this->locationFieldsFor($property->address);
        $addressCount = Address::count();
        $propertyAddressId = $property->address_id;

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->put(route('properties.update', ['id' => $property->id]), $this->updatePayload($property))
            ->assertRedirect();

        $this->assertSame($propertyAddressId, $property->fresh()->address_id);
        $this->assertSame($addressCount, Address::count());

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->from(route('properties.edit', ['id' => $property->id]))
            ->put(route('properties.update', ['id' => $property->id]), array_replace(
                $this->updatePayload($property),
                $location,
                ['address_mode' => 'new']
            ))
            ->assertSessionHasErrors(['address_mode', 'country_id', 'ward_id']);

        $this->assertSame($propertyAddressId, $property->fresh()->address_id);
        $this->assertSame($addressCount, Address::count());
    }

    public function test_admin_inline_address_update_creates_a_fresh_address_and_links_it_to_property(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $oldAddressId = $property->address_id;
        $locationAddress = $this->createAddress(Str::lower(Str::random(8)));
        $payload = $this->updatePayload($property);
        unset($payload['address_id']);
        $payload = array_replace(
            $payload,
            $this->locationFieldsFor($locationAddress),
            [
                'address_mode' => 'new',
                'block' => 'B-19',
                'building_name' => 'Updated Heights',
                'house_number' => '87',
                'street_name' => 'Lake Avenue',
                'unit' => '12A',
                'address_line' => '87 Lake Avenue, Unit 12A',
                'postal_code' => '22202',
            ]
        );
        $addressCount = Address::count();

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('properties.update', ['id' => $property->id]), $payload)
            ->assertRedirect(route('role.property-management', ['roleSlug' => 'admin']));

        $updatedProperty = $property->fresh();
        $newAddress = Address::query()->findOrFail($updatedProperty->address_id);

        $this->assertNotSame($oldAddressId, $newAddress->id);
        $this->assertSame($addressCount + 1, Address::count());
        $this->assertSame($locationAddress->ward_id, $newAddress->ward_id);
        $this->assertSame('B-19', $newAddress->block);
        $this->assertSame('Updated Heights', $newAddress->building_name);
        $this->assertSame('87', $newAddress->house_number);
        $this->assertSame('Lake Avenue', $newAddress->street_name);
        $this->assertSame('12A', $newAddress->unit);
        $this->assertSame('87 Lake Avenue, Unit 12A', $newAddress->address_line);
        $this->assertSame('22202', $newAddress->postal_code);
        $this->assertSame('Updated '.$property->title, $updatedProperty->title);
    }

    public function test_admin_inline_address_update_does_not_change_a_shared_old_address(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $sharedAddress = $property->address;
        $sharedAddressSnapshot = $sharedAddress->only([
            'ward_id',
            'block',
            'building_name',
            'house_number',
            'street_name',
            'unit',
            'address_line',
            'postal_code',
        ]);
        $otherProperty = $this->createProperty($admin);
        $otherProperty->update(['address_id' => $sharedAddress->id]);
        $locationAddress = $this->createAddress(Str::lower(Str::random(8)));
        $payload = $this->updatePayload($property);
        unset($payload['address_id']);
        $payload = array_replace(
            $payload,
            $this->locationFieldsFor($locationAddress),
            [
                'address_mode' => 'new',
                'address_line' => 'A newly entered address',
            ]
        );
        $addressCount = Address::count();

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('properties.update', ['id' => $property->id]), $payload)
            ->assertRedirect(route('role.property-management', ['roleSlug' => 'admin']));

        $this->assertNotSame($sharedAddress->id, $property->fresh()->address_id);
        $this->assertSame($sharedAddress->id, $otherProperty->fresh()->address_id);
        $this->assertSame($sharedAddressSnapshot, $sharedAddress->fresh()->only(array_keys($sharedAddressSnapshot)));
        $this->assertSame($addressCount + 1, Address::count());
    }

    public function test_admin_inline_address_update_rolls_back_when_property_update_fails(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $locationAddress = $this->createAddress(Str::lower(Str::random(8)));
        $payload = $this->updatePayload($property);
        unset($payload['address_id']);
        $payload = array_replace($payload, $this->locationFieldsFor($locationAddress), [
            'address_mode' => 'new',
            'address_line' => 'Transaction rollback address',
        ]);
        $addressCount = Address::count();
        $propertyAddressId = $property->address_id;

        $repository = Mockery::mock(PropertyRepository::class);
        $repository->shouldReceive('findById')
            ->once()
            ->with($property->id)
            ->andReturn($property);
        $repository->shouldReceive('query')
            ->once()
            ->andReturn(Property::query());
        $repository->shouldReceive('getRelations')
            ->once()
            ->andReturn([]);
        $repository->shouldReceive('update')
            ->once()
            ->with($property->id, Mockery::type('array'))
            ->andThrow(new \RuntimeException('Forced property update failure.'));
        $this->app->instance(PropertyRepository::class, $repository);

        try {
            $this->actingAs($admin)
                ->withSession(['active_role_id' => $adminRole->id])
                ->withoutExceptionHandling()
                ->put(route('properties.update', ['id' => $property->id]), $payload);
            $this->fail('Property update should have failed.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Forced property update failure.', $exception->getMessage());
        }

        $this->assertSame($addressCount, Address::count());
        $this->assertSame($propertyAddressId, $property->fresh()->address_id);
    }

    public function test_admin_inline_address_creates_address_and_links_it_to_property(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $locationAddress = $this->createAddress(Str::lower(Str::random(8)));
        $payload = $this->validPayload();
        unset($payload['address_id']);
        $payload = array_replace(
            $payload,
            $this->locationFieldsFor($locationAddress),
            [
                'block' => 'B-12',
                'building_name' => 'Golden Tower',
                'house_number' => '45',
                'street_name' => 'Ocean Road',
                'unit' => '7C',
                'address_line' => 'No. 45, Ocean Road',
                'postal_code' => '11101',
            ]
        );
        $addressCount = Address::count();

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->post(route('properties.store'), $payload)
            ->assertRedirect(route('role.property-management', ['roleSlug' => 'admin']));

        $property = Property::query()->where('title', $payload['title'])->firstOrFail();
        $address = Address::query()->findOrFail($property->address_id);

        $this->assertSame($addressCount + 1, Address::count());
        $this->assertSame($locationAddress->ward_id, $address->ward_id);
        $this->assertSame('B-12', $address->block);
        $this->assertSame('Golden Tower', $address->building_name);
        $this->assertSame('45', $address->house_number);
        $this->assertSame('Ocean Road', $address->street_name);
        $this->assertSame('7C', $address->unit);
        $this->assertSame('No. 45, Ocean Road', $address->address_line);
        $this->assertSame('11101', $address->postal_code);
        $this->assertSame('approved', $property->approval_status);
        $this->assertDatabaseHas('property_listings', [
            'property_id' => $property->id,
            'purpose' => 'rent',
        ]);
    }

    public function test_address_creation_is_rolled_back_when_property_creation_fails(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $locationAddress = $this->createAddress(Str::lower(Str::random(8)));
        $payload = $this->validPayload();
        unset($payload['address_id']);
        $payload = array_replace(
            $payload,
            $this->locationFieldsFor($locationAddress),
            [
                'address_line' => 'Transaction rollback address',
            ]
        );
        $addressCount = Address::count();
        $propertyCount = Property::count();

        $repository = Mockery::mock(PropertyRepository::class);
        $repository->shouldReceive('create')
            ->once()
            ->andThrow(new \RuntimeException('Forced property creation failure.'));
        $this->app->instance(PropertyRepository::class, $repository);

        try {
            $this->actingAs($admin)
                ->withSession(['active_role_id' => $adminRole->id])
                ->withoutExceptionHandling()
                ->post(route('properties.store'), $payload);
            $this->fail('Property creation should have failed.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Forced property creation failure.', $exception->getMessage());
        }

        $this->assertSame($addressCount, Address::count());
        $this->assertSame($propertyCount, Property::count());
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
            ->assertSee($managementUrl, false)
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
            )
            ->assertSee('title="Edit"', false)
            ->assertSee('aria-label="Edit"', false)
            ->assertSee('<svg class="h-4 w-4"', false);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('properties.edit', ['id' => $property->id]))
            ->assertOk()
            ->assertSee(route('properties.update', ['id' => $property->id]), false)
            ->assertSee('name="is_featured"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('name="images[]"', false)
            ->assertSee('id="property-image-dropzone"', false)
            ->assertSee('id="additional-property-image-previews"', false)
            ->assertSee('Drag and drop property images here')
            ->assertSee('click Save changes below to add them')
            ->assertSee('Browse Files')
            ->assertDontSee('name="image"', false)
            ->assertDontSee('New Image Preview')
            ->assertDontSee('Cancel Replacement');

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

    public function test_admin_and_assigned_agent_can_update_property_features_from_edit_page(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        $property = $this->createProperty($admin);
        $this->assignProperty($property, $agent, $admin);
        $existingFeature = Feature::query()->create([
            'name' => 'Existing Feature',
            'is_active' => true,
        ]);
        $replacementFeature = Feature::query()->create([
            'name' => 'Replacement Feature',
            'is_active' => true,
        ]);
        $property->features()->attach($existingFeature->id);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('properties.edit', ['id' => $property->id]))
            ->assertOk()
            ->assertSee('id="property-features"', false)
            ->assertSee('value="'.$existingFeature->id.'"', false)
            ->assertSee('1 selected')
            ->assertSee('checked', false)
            ->assertSee($replacementFeature->name);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('properties.update', ['id' => $property->id]), array_merge(
                $this->updatePayload($property),
                ['features' => [$replacementFeature->id]]
            ))
            ->assertRedirect();

        $this->assertDatabaseHas('property_features', [
            'property_id' => $property->id,
            'feature_id' => $replacementFeature->id,
        ]);
        $this->assertDatabaseMissing('property_features', [
            'property_id' => $property->id,
            'feature_id' => $existingFeature->id,
        ]);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get(route('properties.edit', ['id' => $property->id]))
            ->assertOk()
            ->assertSee('value="'.$replacementFeature->id.'"', false)
            ->assertSee('1 selected')
            ->assertSee('checked', false);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->put(route('properties.update', ['id' => $property->id]), array_merge(
                $this->updatePayload($property),
                ['features' => ['']]
            ))
            ->assertRedirect();

        $this->assertDatabaseMissing('property_features', [
            'property_id' => $property->id,
            'feature_id' => $replacementFeature->id,
        ]);
    }

    public function test_admin_management_filters_by_stored_sale_and_rent_purposes(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $this->createUserWithRoles('Agent');
        $rentalProperty = $this->createProperty($admin);
        $saleProperty = $this->createProperty($admin);

        $rentalProperty->listings()->create([
            'purpose' => 'rent',
            'price' => '1200.00',
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);
        $saleProperty->listings()->create([
            'purpose' => 'sale',
            'price' => '120000.00',
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.property-management', [
                'roleSlug' => 'admin',
                'purpose' => 'rent',
            ]))
            ->assertOk()
            ->assertSee('value="rent" selected', false)
            ->assertViewHas('properties', fn ($properties): bool =>
                $properties->getCollection()->contains('id', $rentalProperty->id)
                && ! $properties->getCollection()->contains('id', $saleProperty->id));

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.property-management', [
                'roleSlug' => 'admin',
                'purpose' => 'sale',
            ]))
            ->assertOk()
            ->assertSee('value="sale" selected', false)
            ->assertViewHas('properties', fn ($properties): bool =>
                $properties->getCollection()->contains('id', $saleProperty->id)
                && ! $properties->getCollection()->contains('id', $rentalProperty->id));
    }

    public function test_admin_property_management_links_to_the_real_add_property_form(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $this->createUserWithRoles('Agent');
        $addPropertyUrl = route('role.add-property', ['roleSlug' => 'admin']);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.property-management', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee('href="'.$addPropertyUrl.'"', false)
            ->assertDontSee('propertyFormModal', false)
            ->assertDontSee('AUTH_PROFILES', false);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($addPropertyUrl)
            ->assertOk()
            ->assertSee('name="title"', false);
    }

    public function test_admin_can_create_a_featured_property(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $payload = array_merge($this->validPayload(), ['is_featured' => '1']);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->post(route('properties.store'), $payload)
            ->assertRedirect(route('role.property-management', ['roleSlug' => 'admin']));

        $this->assertDatabaseHas('properties', [
            'title' => $payload['title'],
            'is_featured' => true,
        ]);
    }

    public function test_admin_can_create_a_non_featured_property_when_checkbox_is_omitted(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $payload = $this->validPayload();

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->post(route('properties.store'), $payload)
            ->assertRedirect(route('role.property-management', ['roleSlug' => 'admin']));

        $this->assertDatabaseHas('properties', [
            'title' => $payload['title'],
            'is_featured' => false,
        ]);
        $property = Property::query()->where('title', $payload['title'])->firstOrFail();
        $this->assertDatabaseMissing('property_assignments', [
            'property_id' => $property->id,
        ]);
    }

    public function test_admin_can_enable_and_disable_featured_status_on_update(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('properties.update', ['id' => $property->id]), array_merge(
                $this->updatePayload($property),
                ['is_featured' => '1']
            ))
            ->assertRedirect(route('role.property-management', ['roleSlug' => 'admin']));

        $this->assertTrue((bool) $property->fresh()->is_featured);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('properties.update', ['id' => $property->id]), $this->updatePayload($property))
            ->assertRedirect(route('role.property-management', ['roleSlug' => 'admin']));

        $this->assertFalse((bool) $property->fresh()->is_featured);
    }

    public function test_non_admin_cannot_set_featured_status_through_a_crafted_request(): void
    {
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        [$admin] = $this->createUserWithRoles('Admin');

        $creationPayload = array_merge($this->validPayload(), ['is_featured' => '1']);
        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->from(route('properties.create'))
            ->post(route('properties.store'), $creationPayload)
            ->assertSessionHasErrors('is_featured');

        $property = $this->createProperty($admin);
        $this->assignProperty($property, $agent, $admin);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->from(route('properties.edit', ['id' => $property->id]))
            ->put(route('properties.update', ['id' => $property->id]), array_merge(
                $this->updatePayload($property),
                ['is_featured' => '1']
            ))
            ->assertSessionHasErrors('is_featured');

        $this->assertFalse((bool) $property->fresh()->is_featured);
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

    public function test_admin_and_assigned_agent_property_details_show_images_and_listing_information(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        $property = $this->createProperty($admin);
        $this->assignProperty($property, $agent, $admin);

        $propertyType = PropertyType::query()->create([
            'property_category_id' => $property->category_id,
            'name' => 'Luxury Residence',
            'slug' => 'luxury-residence',
            'is_active' => true,
        ]);
        $property->update([
            'property_type_id' => $propertyType->id,
            'bedrooms' => 3,
            'bathrooms' => 2,
            'land_area' => 1800,
            'land_area_unit' => 'sqft',
            'floor_area' => 1450,
            'floor_area_unit' => 'sqft',
        ]);

        $feature = Feature::query()->create([
            'name' => 'Rooftop Garden',
            'description' => 'Shared rooftop garden.',
            'is_active' => true,
        ]);
        $property->features()->attach($feature);
        $property->listings()->create([
            'purpose' => 'sale',
            'price' => 250000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);
        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('properties.show', ['id' => $property->id]))
            ->assertOk()
            ->assertSee('No property photos have been uploaded yet.');

        $image = $this->createStoredPropertyImage($property, $admin, 'property-detail.jpg', true, 0);
        $imageUrl = route('properties.image', [
            'id' => $property->id,
            'media' => $image->id,
        ]);

        foreach ([[$admin, $adminRole], [$agent, $agentRole]] as [$user, $role]) {
            $this->actingAs($user)
                ->withSession(['active_role_id' => $role->id])
                ->get(route('properties.show', ['id' => $property->id]))
                ->assertOk()
                ->assertSee('src="'.$imageUrl.'"', false)
                ->assertSee('Property Type')
                ->assertSee('Luxury Residence')
                ->assertSee('Listing Details')
                ->assertSee('MMK 250,000')
                ->assertSee('Rooftop Garden');
        }

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get($imageUrl)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_active_agent_can_edit_a_property_with_their_active_assignment(): void
    {
        Storage::fake('private');
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        [$creator] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($creator);
        $this->assignProperty($property, $agent, $creator);
        $agentManagementUrl = route('role.property-management', ['roleSlug' => 'agent']);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get(route('properties.edit', ['id' => $property->id]))
            ->assertOk()
            ->assertSee('href="'.$agentManagementUrl.'"', false)
            ->assertSee('href="'.$agentManagementUrl.'" class="btn-secondary">Cancel</a>', false);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->put(route('properties.update', ['id' => $property->id]), array_merge(
                $this->updatePayload($property),
                ['images' => [UploadedFile::fake()->image('assigned-agent-image.jpg')]]
            ))
            ->assertRedirect();

        $this->assertDatabaseHas('media', [
            'mediable_type' => Property::class,
            'mediable_id' => $property->id,
            'original_name' => 'assigned-agent-image.jpg',
            'is_primary' => true,
        ]);
    }

    public function test_agent_edit_only_exposes_and_accepts_addresses_used_by_their_active_assignments(): void
    {
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        [$creator] = $this->createUserWithRoles('Admin');
        [$otherAgent] = $this->createUserWithRoles('Agent');
        $property = $this->createProperty($creator);
        $otherProperty = $this->createProperty($creator);
        $this->assignProperty($property, $agent, $creator);
        $this->assignProperty($otherProperty, $otherAgent, $creator);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get(route('properties.edit', ['id' => $property->id]))
            ->assertOk()
            ->assertSee('<input type="hidden" name="address_id" value="'.$property->address_id.'">', false)
            ->assertDontSee('id="address_id"', false)
            ->assertSee($property->address->address_line)
            ->assertDontSee($otherProperty->address->address_line);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->from(route('properties.edit', ['id' => $property->id]))
            ->put(route('properties.update', ['id' => $property->id]), array_replace(
                $this->updatePayload($property),
                ['address_id' => $otherProperty->address_id]
            ))
            ->assertSessionHasErrors(['address_id']);

        $this->assertSame($property->address_id, $property->fresh()->address_id);
    }

    public function test_admin_can_select_an_existing_address_from_another_property(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $otherProperty = $this->createProperty($admin);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('properties.update', ['id' => $property->id]), array_replace(
                $this->updatePayload($property),
                ['address_id' => $otherProperty->address_id]
            ))
            ->assertRedirect(route('role.property-management', ['roleSlug' => 'admin']));

        $this->assertSame($otherProperty->address_id, $property->fresh()->address_id);
    }

    public function test_agent_cannot_forge_approval_status_during_property_update(): void
    {
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        [$admin] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $this->assignProperty($property, $agent, $admin);
        $payload = $this->updatePayload($property);
        $payload['title'] = $property->title;
        $payload['approval_status'] = 'approved';

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->put(route('properties.update', ['id' => $property->id]), $payload)
            ->assertRedirect();

        $this->assertSame('pending', $property->fresh()->approval_status);
    }

    public function test_agent_cannot_forge_an_assignment_during_property_update(): void
    {
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        [$otherAgent] = $this->createUserWithRoles('Agent');
        [$admin] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $assignment = $this->assignProperty($property, $agent, $admin);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->from(route('properties.edit', ['id' => $property->id]))
            ->put(route('properties.update', ['id' => $property->id]), array_replace(
                $this->updatePayload($property),
                ['agent_id' => $otherAgent->id]
            ))
            ->assertSessionHasErrors(['agent_id']);

        $this->assertSame($agent->id, $assignment->fresh()->agent_id);
        $this->assertNull($assignment->fresh()->unassigned_at);
        $this->assertDatabaseMissing('property_assignments', [
            'property_id' => $property->id,
            'agent_id' => $otherAgent->id,
            'unassigned_at' => null,
        ]);
    }

    public function test_property_update_service_rechecks_agent_assignment_inside_transaction(): void
    {
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        [$admin] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $assignment = $this->assignProperty($property, $agent, $admin);

        $this->actingAs($agent)->withSession(['active_role_id' => $agentRole->id]);
        $this->assertTrue($agent->can('update', $property));
        $assignment->update(['unassigned_at' => now()]);

        try {
            app(PropertyService::class)->update($property->id, $this->updatePayload($property));
            $this->fail('A formerly assigned Agent must not update a property after unassignment.');
        } catch (AuthorizationException) {
            $this->assertSame($property->title, $property->fresh()->title);
        }
    }

    public function test_listing_update_service_rechecks_agent_assignment_inside_transaction(): void
    {
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        [$admin] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $assignment = $this->assignProperty($property, $agent, $admin);
        $listing = $property->listings()->firstOrFail();

        $this->actingAs($agent)->withSession(['active_role_id' => $agentRole->id]);
        $this->assertTrue($agent->can('update', $property));
        $assignment->update(['unassigned_at' => now()]);

        try {
            app(PropertyListingService::class)->updateForProperty(
                $property->id,
                $listing->id,
                ['listing_status' => 'sold']
            );
            $this->fail('A formerly assigned Agent must not update a listing after unassignment.');
        } catch (AuthorizationException) {
            $this->assertSame('available', $listing->fresh()->listing_status);
        }
    }

    public function test_admin_can_append_images_without_replacing_existing_gallery_or_primary(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $existingImage = $this->createStoredPropertyImage($property, $admin, 'existing-primary.jpg', true, 0);
        $existingPath = $existingImage->file_path;

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->from(route('properties.edit', ['id' => $property->id]))
            ->put(route('properties.update', ['id' => $property->id]), array_merge(
                $this->updatePayload($property),
                ['images' => [
                    UploadedFile::fake()->image('additional.jpg'),
                    UploadedFile::fake()->image('additional-two.jpg'),
                ]]
            ))
            ->assertRedirect(route('properties.edit', ['id' => $property->id]));

        $existingImage->refresh();
        $this->assertSame($existingPath, $existingImage->file_path);
        $this->assertTrue($existingImage->is_primary);
        Storage::disk('private')->assertExists($existingPath);

        $addedImage = $property->fresh()->media()
            ->where('original_name', 'additional.jpg')
            ->firstOrFail();

        $this->assertFalse($addedImage->is_primary);
        $this->assertSame(1, $addedImage->sort_order);
        Storage::disk('private')->assertExists($addedImage->file_path);

        $secondAddedImage = $property->fresh()->media()
            ->where('original_name', 'additional-two.jpg')
            ->firstOrFail();
        $this->assertFalse($secondAddedImage->is_primary);
        $this->assertSame(2, $secondAddedImage->sort_order);
        Storage::disk('private')->assertExists($secondAddedImage->file_path);
        $this->assertSame(3, $property->fresh()->media()->count());
    }

    public function test_first_appended_image_becomes_primary_when_property_has_no_primary_image(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('properties.update', ['id' => $property->id]), array_merge(
                $this->updatePayload($property),
                ['images' => [UploadedFile::fake()->image('first-gallery-image.jpg')]]
            ))
            ->assertRedirect(route('properties.edit', ['id' => $property->id]));

        $this->assertDatabaseHas('media', [
            'mediable_type' => Property::class,
            'mediable_id' => $property->id,
            'original_name' => 'first-gallery-image.jpg',
            'is_primary' => true,
            'sort_order' => 0,
        ]);
    }

    public function test_gallery_upload_enforces_twelve_image_total_limit(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);

        for ($index = 0; $index < 12; $index++) {
            $this->createStoredPropertyImage(
                $property,
                $admin,
                'existing-'.$index.'.jpg',
                $index === 0,
                $index
            );
        }

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->from(route('properties.edit', ['id' => $property->id]))
            ->put(route('properties.update', ['id' => $property->id]), array_merge(
                $this->updatePayload($property),
                ['images' => [UploadedFile::fake()->image('over-limit.jpg')]]
            ))
            ->assertRedirect(route('properties.edit', ['id' => $property->id]))
            ->assertSessionHasErrors('images');

        $this->assertSame(12, $property->fresh()->media()->count());
        $this->assertCount(12, Storage::disk('private')->allFiles());
    }

    public function test_gallery_upload_rejects_invalid_files_and_legacy_single_image_replacement(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $existingImage = $this->createStoredPropertyImage($property, $admin, 'existing.jpg', true, 0);
        $existingPath = $existingImage->file_path;

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->from(route('properties.edit', ['id' => $property->id]))
            ->put(route('properties.update', ['id' => $property->id]), array_merge(
                $this->updatePayload($property),
                ['images' => [UploadedFile::fake()->create('notes.txt', 5, 'text/plain')]]
            ))
            ->assertRedirect(route('properties.edit', ['id' => $property->id]))
            ->assertSessionHasErrors('images.0');

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->from(route('properties.edit', ['id' => $property->id]))
            ->put(route('properties.update', ['id' => $property->id]), array_merge(
                $this->updatePayload($property),
                ['image' => UploadedFile::fake()->image('replacement.jpg')]
            ))
            ->assertRedirect(route('properties.edit', ['id' => $property->id]))
            ->assertSessionHasErrors('image');

        $existingImage->refresh();
        $this->assertSame($existingPath, $existingImage->file_path);
        $this->assertSame(1, $property->fresh()->media()->count());
        Storage::disk('private')->assertExists($existingPath);
    }

    public function test_unassigned_agent_cannot_append_property_gallery_images(): void
    {
        Storage::fake('private');
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        [$admin] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->put(route('properties.update', ['id' => $property->id]), array_merge(
                $this->updatePayload($property),
                ['images' => [UploadedFile::fake()->image('unauthorized.jpg')]]
            ))
            ->assertForbidden();

        $this->assertSame(0, $property->fresh()->media()->count());
        $this->assertSame([], Storage::disk('private')->allFiles());
    }

    public function test_admin_can_change_primary_image_without_changing_gallery_order_or_files(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $oldPrimary = $this->createStoredPropertyImage($property, $admin, 'old-primary.jpg', true, 0);
        $newPrimary = $this->createStoredPropertyImage($property, $admin, 'new-primary.jpg', false, 4);
        $otherImage = $this->createStoredPropertyImage($property, $admin, 'other-image.jpg', false, 8);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->post(route('properties.images.primary', [
                'id' => $property->id,
                'media' => $newPrimary->id,
            ]))
            ->assertRedirect(route('properties.edit', ['id' => $property->id]))
            ->assertSessionHas('success', 'Primary property image updated.');

        $oldPrimary->refresh();
        $newPrimary->refresh();
        $otherImage->refresh();

        $this->assertFalse($oldPrimary->is_primary);
        $this->assertTrue($newPrimary->is_primary);
        $this->assertFalse($otherImage->is_primary);
        $this->assertSame([0, 4, 8], $property->fresh()->media()->orderBy('sort_order')->pluck('sort_order')->all());
        $this->assertSame(3, $property->fresh()->media()->count());
        Storage::disk('private')->assertExists($oldPrimary->file_path);
        Storage::disk('private')->assertExists($newPrimary->file_path);
        Storage::disk('private')->assertExists($otherImage->file_path);
    }

    public function test_edit_gallery_primary_button_uses_a_standalone_csrf_protected_post_form(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $this->createStoredPropertyImage($property, $admin, 'current-primary.jpg', true, 0);
        $selectableImage = $this->createStoredPropertyImage($property, $admin, 'selectable-image.jpg', false, 1);
        $actionUrl = route('properties.images.primary', [
            'id' => $property->id,
            'media' => $selectableImage->id,
        ]);

        $response = $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('properties.edit', ['id' => $property->id]))
            ->assertOk()
            ->assertSee('action="'.$actionUrl.'"', false)
            ->assertSee('method="POST"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('Set as Primary')
            ->assertDontSee('form="set-primary-image-', false);

        $this->assertStringContainsString($actionUrl, $response->getContent());
    }

    public function test_gallery_delete_form_targets_one_media_record_with_csrf_and_delete_method(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $firstImage = $this->createStoredPropertyImage($property, $admin, 'first.jpg', true, 0);
        $secondImage = $this->createStoredPropertyImage($property, $admin, 'second.jpg', false, 1);
        $deleteUrl = route('properties.images.destroy', [
            'id' => $property->id,
            'media' => $secondImage->id,
        ]);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('properties.edit', ['id' => $property->id]))
            ->assertOk()
            ->assertSee('action="'.$deleteUrl.'"', false)
            ->assertSee('method="POST"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('Delete Image');
    }

    public function test_edit_gallery_order_and_listing_price_use_the_single_property_save_form(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $first = $this->createStoredPropertyImage($property, $admin, 'reorder-form-first.jpg', true, 0);
        $second = $this->createStoredPropertyImage($property, $admin, 'reorder-form-second.jpg', false, 1);
        $listing = $property->listings()->create([
            'purpose' => 'sale',
            'price' => 100000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);
        $updateUrl = route('properties.update', ['id' => $property->id]);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('properties.edit', ['id' => $property->id]))
            ->assertOk()
            ->assertSee('action="'.$updateUrl.'"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('name="positions['.$first->id.']"', false)
            ->assertSee('name="positions['.$second->id.']"', false)
            ->assertSee('form="property-edit-form"', false)
            ->assertSee('name="listing_prices['.$listing->id.']"', false)
            ->assertDontSee('Save price')
            ->assertDontSee('Save Gallery Order')
            ->assertSee('data-gallery-drag-handle', false)
            ->assertSee('Save changes');

        $payload = array_replace(
            $this->updatePayload($property),
            [
                'listing_prices' => [$listing->id => '125000.50'],
                'media_ids' => [$second->id, $first->id],
                'positions' => [$second->id => '1', $first->id => '2'],
            ]
        );

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put($updateUrl, $payload)
            ->assertRedirect();

        $this->assertDatabaseHas('property_listings', [
            'id' => $listing->id,
            'price' => '125000.50',
        ]);
        $auditLog = AuditLog::query()
            ->where('auditable_type', $property->getMorphClass())
            ->where('auditable_id', $property->getKey())
            ->where('action', 'property.updated')
            ->firstOrFail();
        $this->assertSame(
            '100000.00',
            $auditLog->old_values['listings'][$listing->id]['price']
        );
        $this->assertSame(
            '125000.50',
            $auditLog->new_values['listings'][$listing->id]['price']
        );
        $this->assertSame(
            [$second->id, $first->id],
            $property->fresh()->media()->orderBy('sort_order')->orderBy('id')->pluck('id')->all()
        );
    }

    public function test_deleting_non_primary_gallery_image_preserves_primary_and_other_images(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $primary = $this->createStoredPropertyImage($property, $admin, 'primary.jpg', true, 0);
        $deletedImage = $this->createStoredPropertyImage($property, $admin, 'delete-me.jpg', false, 1);
        $otherImage = $this->createStoredPropertyImage($property, $admin, 'keep.jpg', false, 2);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->delete(route('properties.images.destroy', [
                'id' => $property->id,
                'media' => $deletedImage->id,
            ]))
            ->assertRedirect(route('properties.edit', ['id' => $property->id]))
            ->assertSessionHas('success', 'Property gallery image deleted.');

        $this->assertDatabaseMissing('media', ['id' => $deletedImage->id]);
        $this->assertDatabaseHas('media', ['id' => $primary->id, 'is_primary' => true]);
        $this->assertDatabaseHas('media', ['id' => $otherImage->id]);
        $this->assertSame(2, $property->fresh()->media()->count());
        $this->assertTrue($primary->fresh()->is_primary);
        $this->assertDatabaseHas('media', ['id' => $otherImage->id, 'sort_order' => 2]);
        Storage::disk('private')->assertMissing($deletedImage->file_path);
        Storage::disk('private')->assertExists($primary->file_path);
        Storage::disk('private')->assertExists($otherImage->file_path);
    }

    public function test_deleting_primary_gallery_image_promotes_next_by_sort_order_then_id(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $primary = $this->createStoredPropertyImage($property, $admin, 'primary-to-delete.jpg', true, 0);
        $laterById = $this->createStoredPropertyImage($property, $admin, 'later-id.jpg', false, 1);
        $nextPrimary = $this->createStoredPropertyImage($property, $admin, 'next-primary.jpg', false, 1);
        $this->assertLessThan($nextPrimary->id, $laterById->id);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->delete(route('properties.images.destroy', [
                'id' => $property->id,
                'media' => $primary->id,
            ]))
            ->assertRedirect(route('properties.edit', ['id' => $property->id]))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('media', ['id' => $primary->id]);
        $this->assertTrue($laterById->fresh()->is_primary);
        $this->assertFalse($nextPrimary->fresh()->is_primary);
        $this->assertSame([1, 1], $property->fresh()->media()->orderBy('sort_order')->pluck('sort_order')->all());
        Storage::disk('private')->assertMissing($primary->file_path);
    }

    public function test_deleting_final_gallery_image_leaves_no_primary_image(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $onlyImage = $this->createStoredPropertyImage($property, $admin, 'only.jpg', true, 0);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->delete(route('properties.images.destroy', [
                'id' => $property->id,
                'media' => $onlyImage->id,
            ]))
            ->assertRedirect(route('properties.edit', ['id' => $property->id]))
            ->assertSessionHas('success');

        $this->assertSame(0, $property->fresh()->media()->count());
        $this->assertSame(0, $property->fresh()->media()->where('is_primary', true)->count());
        Storage::disk('private')->assertMissing($onlyImage->file_path);
    }

    public function test_gallery_delete_rejects_foreign_property_media(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $otherProperty = $this->createProperty($admin);
        $foreignImage = $this->createStoredPropertyImage($otherProperty, $admin, 'foreign.jpg', true, 0);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->delete(route('properties.images.destroy', [
                'id' => $property->id,
                'media' => $foreignImage->id,
            ]))
            ->assertRedirect(route('properties.edit', ['id' => $property->id]))
            ->assertSessionHas('error', 'That image is not available in this property gallery.');

        $this->assertDatabaseHas('media', ['id' => $foreignImage->id]);
        $this->assertTrue($foreignImage->fresh()->is_primary);
        Storage::disk('private')->assertExists($foreignImage->file_path);
    }

    public function test_gallery_delete_rejects_media_outside_the_property_uploads_collection(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $unrelatedMedia = $this->createStoredPropertyImage($property, $admin, 'unrelated.jpg', true, 0);
        $unrelatedMedia->update(['collection_name' => 'documents']);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->delete(route('properties.images.destroy', [
                'id' => $property->id,
                'media' => $unrelatedMedia->id,
            ]))
            ->assertRedirect(route('properties.edit', ['id' => $property->id]))
            ->assertSessionHas('error', 'That image is not available in this property gallery.');

        $this->assertDatabaseHas('media', ['id' => $unrelatedMedia->id, 'collection_name' => 'documents']);
        Storage::disk('private')->assertExists($unrelatedMedia->file_path);
    }

    public function test_gallery_delete_keeps_a_file_still_referenced_by_other_media(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $firstReference = $this->createStoredPropertyImage($property, $admin, 'shared-one.jpg', false, 0);
        $secondReference = $this->createStoredPropertyImage($property, $admin, 'shared-two.jpg', true, 1);
        $secondReference->update(['file_path' => $firstReference->file_path]);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->delete(route('properties.images.destroy', [
                'id' => $property->id,
                'media' => $firstReference->id,
            ]))
            ->assertRedirect(route('properties.edit', ['id' => $property->id]))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('media', ['id' => $firstReference->id]);
        $this->assertDatabaseHas('media', ['id' => $secondReference->id, 'file_path' => $firstReference->file_path]);
        Storage::disk('private')->assertExists($firstReference->file_path);
    }

    public function test_gallery_delete_requires_property_update_authorization(): void
    {
        Storage::fake('private');
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        [$admin] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $image = $this->createStoredPropertyImage($property, $admin, 'protected.jpg', true, 0);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->delete(route('properties.images.destroy', [
                'id' => $property->id,
                'media' => $image->id,
            ]))
            ->assertForbidden();

        $this->assertDatabaseHas('media', ['id' => $image->id]);

        $this->assignProperty($property, $agent, $admin);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->delete(route('properties.images.destroy', [
                'id' => $property->id,
                'media' => $image->id,
            ]))
            ->assertRedirect(route('properties.edit', ['id' => $property->id]))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('media', ['id' => $image->id]);
        Storage::disk('private')->assertMissing($image->file_path);
    }

    public function test_admin_can_reorder_the_complete_gallery_without_changing_primary_image(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $first = $this->createStoredPropertyImage($property, $admin, 'order-first.jpg', true, 0);
        $second = $this->createStoredPropertyImage($property, $admin, 'order-second.jpg', false, 1);
        $third = $this->createStoredPropertyImage($property, $admin, 'order-third.jpg', false, 2);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('properties.images.reorder', ['id' => $property->id]), [
                'media_ids' => [$third->id, $first->id, $second->id],
            ])
            ->assertRedirect(route('properties.edit', ['id' => $property->id]))
            ->assertSessionHas('success', 'Property gallery order updated.');

        $this->assertSame(
            [$third->id, $first->id, $second->id],
            $property->fresh()->media()->orderBy('sort_order')->orderBy('id')->pluck('id')->all()
        );
        $this->assertSame([0, 1, 2], $property->fresh()->media()->orderBy('sort_order')->pluck('sort_order')->all());
        $this->assertTrue($first->fresh()->is_primary);
        $this->assertFalse($second->fresh()->is_primary);
        $this->assertFalse($third->fresh()->is_primary);
    }

    public function test_reorder_fallback_accepts_a_complete_unique_position_map(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $first = $this->createStoredPropertyImage($property, $admin, 'position-first.jpg', true, 0);
        $second = $this->createStoredPropertyImage($property, $admin, 'position-second.jpg', false, 1);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('properties.images.reorder', ['id' => $property->id]), [
                'positions' => [$first->id => '2', $second->id => '1'],
            ])
            ->assertRedirect(route('properties.edit', ['id' => $property->id]))
            ->assertSessionHas('success');

        $this->assertSame(
            [$second->id, $first->id],
            $property->fresh()->media()->orderBy('sort_order')->orderBy('id')->pluck('id')->all()
        );
        $this->assertTrue($first->fresh()->is_primary);
    }

    public function test_reorder_accepts_matching_media_id_and_position_representations(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $first = $this->createStoredPropertyImage($property, $admin, 'both-first.jpg', true, 0);
        $second = $this->createStoredPropertyImage($property, $admin, 'both-second.jpg', false, 1);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('properties.images.reorder', ['id' => $property->id]), [
                'media_ids' => [$second->id, $first->id],
                'positions' => [$second->id => '1', $first->id => '2'],
            ])
            ->assertRedirect(route('properties.edit', ['id' => $property->id]))
            ->assertSessionHas('success', 'Property gallery order updated.');

        $this->assertSame(
            [$second->id, $first->id],
            $property->fresh()->media()->orderBy('sort_order')->orderBy('id')->pluck('id')->all()
        );
        $this->assertTrue($first->fresh()->is_primary);
    }

    public function test_reorder_rejects_inconsistent_media_id_and_position_representations(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $first = $this->createStoredPropertyImage($property, $admin, 'mismatch-first.jpg', true, 0);
        $second = $this->createStoredPropertyImage($property, $admin, 'mismatch-second.jpg', false, 1);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->from(route('properties.edit', ['id' => $property->id]))
            ->put(route('properties.images.reorder', ['id' => $property->id]), [
                'media_ids' => [$second->id, $first->id],
                'positions' => [$first->id => '1', $second->id => '2'],
            ])
            ->assertRedirect(route('properties.edit', ['id' => $property->id]))
            ->assertSessionHasErrors('positions');

        $this->assertSame(
            [$first->id, $second->id],
            $property->fresh()->media()->orderBy('sort_order')->orderBy('id')->pluck('id')->all()
        );
        $this->assertTrue($first->fresh()->is_primary);
    }

    public function test_reorder_rejects_missing_duplicate_foreign_and_ineligible_media_ids(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $first = $this->createStoredPropertyImage($property, $admin, 'eligible-first.jpg', true, 0);
        $second = $this->createStoredPropertyImage($property, $admin, 'eligible-second.jpg', false, 1);
        $otherProperty = $this->createProperty($admin);
        $foreignImage = $this->createStoredPropertyImage($otherProperty, $admin, 'foreign-order.jpg', false, 0);
        $unsupportedImage = $this->createStoredPropertyImage($property, $admin, 'unsupported-order.jpg', false, 2);
        $unsupportedImage->update(['collection_name' => 'documents']);

        $requests = [
            ['media_ids' => [$first->id]],
            ['media_ids' => [$first->id, $first->id]],
            ['media_ids' => [$first->id, $foreignImage->id]],
            ['media_ids' => [$first->id, $unsupportedImage->id]],
        ];

        foreach ($requests as $index => $payload) {
            $expectedError = $index === 1 ? 'media_ids.1' : 'media_ids';
            $this->actingAs($admin)
                ->withSession(['active_role_id' => $adminRole->id])
                ->from(route('properties.edit', ['id' => $property->id]))
                ->put(route('properties.images.reorder', ['id' => $property->id]), $payload)
                ->assertRedirect(route('properties.edit', ['id' => $property->id]))
                ->assertSessionHasErrors($expectedError);
        }

        $this->assertSame([0, 1, 2], $property->fresh()->media()->orderBy('sort_order')->pluck('sort_order')->all());
        $this->assertTrue($first->fresh()->is_primary);
        $this->assertDatabaseHas('media', ['id' => $foreignImage->id]);
    }

    public function test_assigned_agent_can_reorder_but_unassigned_agent_cannot(): void
    {
        Storage::fake('private');
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        [$admin] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $first = $this->createStoredPropertyImage($property, $admin, 'agent-order-first.jpg', true, 0);
        $second = $this->createStoredPropertyImage($property, $admin, 'agent-order-second.jpg', false, 1);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->put(route('properties.images.reorder', ['id' => $property->id]), [
                'media_ids' => [$second->id, $first->id],
            ])
            ->assertForbidden();

        $this->assignProperty($property, $agent, $admin);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->put(route('properties.images.reorder', ['id' => $property->id]), [
                'media_ids' => [$second->id, $first->id],
            ])
            ->assertRedirect(route('properties.edit', ['id' => $property->id]))
            ->assertSessionHas('success');

        $this->assertSame(
            [$second->id, $first->id],
            $property->fresh()->media()->orderBy('sort_order')->orderBy('id')->pluck('id')->all()
        );
        $this->assertTrue($first->fresh()->is_primary);
    }

    public function test_customer_cannot_reorder_property_gallery(): void
    {
        [$customer, $customerRole] = $this->createUserWithRoles('Customer');
        [$admin] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $image = $this->createStoredPropertyImage($property, $admin, 'customer-order.jpg', true, 0);

        $this->actingAs($customer)
            ->withSession(['active_role_id' => $customerRole->id])
            ->put(route('properties.images.reorder', ['id' => $property->id]), [
                'media_ids' => [$image->id],
            ])
            ->assertForbidden();

        $this->assertSame(0, $image->fresh()->sort_order);
    }

    public function test_admin_management_cover_uses_primary_after_gallery_order_changes(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $primary = $this->createStoredPropertyImage($property, $admin, 'admin-cover-primary.jpg', true, 2);
        $firstInOrder = $this->createStoredPropertyImage($property, $admin, 'admin-cover-first.jpg', false, 0);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.property-management', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee(route('properties.image', ['id' => $property->id, 'media' => $primary->id]), false)
            ->assertDontSee(route('properties.image', ['id' => $property->id, 'media' => $firstInOrder->id]), false);
    }

    public function test_admin_edit_gallery_follows_sort_order_without_moving_primary_status(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $firstInOrder = $this->createStoredPropertyImage($property, $admin, 'edit-order-first.jpg', false, 0);
        $primary = $this->createStoredPropertyImage($property, $admin, 'edit-order-primary.jpg', true, 2);
        $secondInOrder = $this->createStoredPropertyImage($property, $admin, 'edit-order-second.jpg', false, 1);

        $response = $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('properties.edit', ['id' => $property->id]))
            ->assertOk()
            ->assertSee('Primary Image');

        $content = $response->getContent();
        $firstPosition = strpos($content, route('properties.image', ['id' => $property->id, 'media' => $firstInOrder->id]));
        $secondPosition = strpos($content, route('properties.image', ['id' => $property->id, 'media' => $secondInOrder->id]));
        $primaryPosition = strpos($content, route('properties.image', ['id' => $property->id, 'media' => $primary->id]));

        $this->assertNotFalse($firstPosition);
        $this->assertNotFalse($secondPosition);
        $this->assertNotFalse($primaryPosition);
        $this->assertLessThan($secondPosition, $firstPosition);
        $this->assertLessThan($primaryPosition, $secondPosition);
        $this->assertTrue($primary->fresh()->is_primary);
    }

    public function test_edit_gallery_marks_and_loads_the_persisted_primary_media_id(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $this->createStoredPropertyImage($property, $admin, 'old-preview.jpg', false, 0);
        $primaryImage = $this->createStoredPropertyImage($property, $admin, 'current-primary.jpg', true, 1);
        $primaryUrl = route('properties.image', [
            'id' => $property->id,
            'media' => $primaryImage->id,
        ]);

        $response = $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('properties.edit', ['id' => $property->id]))
            ->assertOk();

        $response->assertSee($primaryUrl, false)
            ->assertSee('Primary Image');
    }

    public function test_controller_does_not_report_success_when_selected_image_is_already_primary(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $primaryImage = $this->createStoredPropertyImage($property, $admin, 'already-primary.jpg', true, 0);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->post(route('properties.images.primary', [
                'id' => $property->id,
                'media' => $primaryImage->id,
            ]))
            ->assertRedirect(route('properties.edit', ['id' => $property->id]))
            ->assertSessionHas('error', 'That image is already the primary image.')
            ->assertSessionMissing('success');

        $this->assertTrue($primaryImage->fresh()->is_primary);
    }

    public function test_admin_property_management_uses_the_current_primary_media_url(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $previousPrimary = $this->createStoredPropertyImage($property, $admin, 'management-old.jpg', true, 0);
        $selectedImage = $this->createStoredPropertyImage($property, $admin, 'management-current.jpg', false, 1);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->post(route('properties.images.primary', [
                'id' => $property->id,
                'media' => $selectedImage->id,
            ]))
            ->assertRedirect(route('properties.edit', ['id' => $property->id]));

        $currentImageUrl = route('properties.image', [
            'id' => $property->id,
            'media' => $selectedImage->id,
        ]);
        $previousImageUrl = route('properties.image', [
            'id' => $property->id,
            'media' => $previousPrimary->id,
        ]);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.property-management', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee($currentImageUrl, false)
            ->assertDontSee($previousImageUrl, false);
    }

    public function test_primary_action_rejects_media_from_another_property(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $otherProperty = $this->createProperty($admin);
        $propertyPrimary = $this->createStoredPropertyImage($property, $admin, 'property-primary.jpg', true, 0);
        $foreignImage = $this->createStoredPropertyImage($otherProperty, $admin, 'foreign-image.jpg', true, 0);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->post(route('properties.images.primary', [
                'id' => $property->id,
                'media' => $foreignImage->id,
            ]))
            ->assertRedirect(route('properties.edit', ['id' => $property->id]))
            ->assertSessionHas('error', 'That image is not available in this property gallery.');

        $this->assertTrue($propertyPrimary->fresh()->is_primary);
        $this->assertTrue($foreignImage->fresh()->is_primary);
    }

    public function test_assigned_agent_can_set_primary_but_unassigned_agent_cannot(): void
    {
        Storage::fake('private');
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        [$admin] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $oldPrimary = $this->createStoredPropertyImage($property, $admin, 'agent-old-primary.jpg', true, 0);
        $newPrimary = $this->createStoredPropertyImage($property, $admin, 'agent-new-primary.jpg', false, 1);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->post(route('properties.images.primary', [
                'id' => $property->id,
                'media' => $newPrimary->id,
            ]))
            ->assertForbidden();

        $this->assertTrue($oldPrimary->fresh()->is_primary);

        $this->assignProperty($property, $agent, $admin);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->post(route('properties.images.primary', [
                'id' => $property->id,
                'media' => $newPrimary->id,
            ]))
            ->assertRedirect(route('properties.edit', ['id' => $property->id]));

        $this->assertFalse($oldPrimary->fresh()->is_primary);
        $this->assertTrue($newPrimary->fresh()->is_primary);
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

    public function test_assigned_agent_can_update_listing_price_from_property_edit_page(): void
    {
        [$agent, $agentRole] = $this->createUserWithRoles('Agent');
        [$admin] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);
        $this->assignProperty($property, $agent, $admin);
        $listing = $property->listings()->create([
            'purpose' => 'sale',
            'price' => 100000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);
        $rentListing = $property->listings()->create([
            'purpose' => 'rent',
            'price' => 2000,
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);
        $saleEditUrl = route('properties.edit', [
            'id' => $property->id,
            'listing_id' => $listing->id,
        ]);
        $rentEditUrl = route('properties.edit', [
            'id' => $property->id,
            'listing_id' => $rentListing->id,
        ]);
        $saleUpdateUrl = route('properties.update', [
            'id' => $property->id,
            'listing_id' => $listing->id,
        ]);
        $rentUpdateUrl = route('properties.update', [
            'id' => $property->id,
            'listing_id' => $rentListing->id,
        ]);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get($saleEditUrl)
            ->assertOk()
            ->assertSee('Property Listings')
            ->assertSee('Sale listing')
            ->assertDontSee('Rent listing')
            ->assertSee('name="listing_prices['.$listing->id.']"', false)
            ->assertDontSee('name="listing_prices['.$rentListing->id.']"', false)
            ->assertSee('action="'.$saleUpdateUrl.'"', false)
            ->assertDontSee('action="'.$rentUpdateUrl.'"', false)
            ->assertSee('Save changes')
            ->assertDontSee('Save price');

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get($rentEditUrl)
            ->assertOk()
            ->assertSee('Rent listing')
            ->assertDontSee('Sale listing')
            ->assertSee('name="listing_prices['.$rentListing->id.']"', false)
            ->assertDontSee('name="listing_prices['.$listing->id.']"', false)
            ->assertSee('action="'.$rentUpdateUrl.'"', false)
            ->assertDontSee('action="'.$saleUpdateUrl.'"', false);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->from($saleEditUrl)
            ->put($saleUpdateUrl, array_replace(
                $this->updatePayload($property),
                ['listing_prices' => [$listing->id => '125000.50']]
            ))
            ->assertRedirect($saleEditUrl);

        $this->assertDatabaseHas('property_listings', [
            'id' => $listing->id,
            'price' => '125000.50',
        ]);
        $this->assertDatabaseHas('property_listings', [
            'id' => $rentListing->id,
            'price' => '2000.00',
        ]);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->from($rentEditUrl)
            ->put($rentUpdateUrl, array_replace(
                $this->updatePayload($property),
                ['listing_prices' => [$rentListing->id => '2500.00']]
            ))
            ->assertRedirect($rentEditUrl);

        $this->assertDatabaseHas('property_listings', [
            'id' => $listing->id,
            'price' => '125000.50',
        ]);
        $this->assertDatabaseHas('property_listings', [
            'id' => $rentListing->id,
            'price' => '2500.00',
        ]);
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
            ->assertRedirect(route('role.property-management', ['roleSlug' => 'admin']));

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
            ->assertSee($assigned->title)
            ->assertSee('Map location needed')
            ->assertSee('#existing-address-location-heading', false);
    }

    public function test_property_detail_back_link_returns_to_history_with_management_fallback(): void
    {
        [$admin, $adminRole] = $this->createUserWithRoles('Admin');
        $property = $this->createProperty($admin);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('properties.show', ['id' => $property->id]))
            ->assertOk()
            ->assertSee('href="'.route('role.property-management', ['roleSlug' => 'admin']).'"', false)
            ->assertSee('window.history.back()', false)
            ->assertDontSee('href="'.route('properties.index').'"', false);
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

    private function createStoredPropertyImage(
        Property $property,
        User $uploader,
        string $name,
        bool $primary,
        int $sortOrder
    ): Media {
        $path = 'uploads/'.$name;
        Storage::disk('private')->put($path, 'stored-test-image');

        return $property->media()->create([
            'disk' => 'private',
            'file_path' => $path,
            'original_name' => $name,
            'mime_type' => 'image/jpeg',
            'file_size' => strlen('stored-test-image'),
            'is_primary' => $primary,
            'sort_order' => $sortOrder,
            'uploaded_by' => $uploader->id,
        ]);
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

    private function locationFieldsFor(Address $address): array
    {
        $ward = $address->ward()
            ->with('township.district.stateRegion')
            ->firstOrFail();
        $township = $ward->township;
        $district = $township->district;
        $state = $district->stateRegion;

        return [
            'country_id' => $state->country_id,
            'state_id' => $state->id,
            'district_id' => $district->id,
            'township_id' => $township->id,
            'ward_id' => $ward->id,
        ];
    }

    private function createPublicMapProperty(
        User $creator,
        string $typeName,
        string $purpose,
        float $price,
        int $bedrooms,
        float $bathrooms,
        string $townshipName,
        string $approvalStatus = 'approved',
        string $listingStatus = 'available',
        ?string $latitude = '16.8661000',
        ?string $longitude = '96.1951000',
    ): Property {
        $property = $this->createProperty($creator);
        $type = PropertyType::query()->create([
            'property_category_id' => $property->category_id,
            'name' => $typeName,
            'slug' => Str::slug($typeName).'-'.Str::lower(Str::random(5)),
            'is_active' => true,
        ]);
        $property->update([
            'property_type_id' => $type->id,
            'bedrooms' => $bedrooms,
            'bathrooms' => $bathrooms,
            'approval_status' => $approvalStatus,
            'reviewed_at' => $approvalStatus === 'approved' ? now() : null,
        ]);
        $property->address->ward->township->update(['name' => $townshipName]);
        $property->address->update([
            'latitude' => $latitude,
            'longitude' => $longitude,
        ]);
        $property->listings()->create([
            'purpose' => $purpose,
            'price' => $price,
            'currency' => 'MMK',
            'listing_status' => $listingStatus,
        ]);

        return $property->fresh(['address', 'propertyType', 'listings']);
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
