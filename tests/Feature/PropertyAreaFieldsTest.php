<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Country;
use App\Models\District;
use App\Models\Property;
use App\Models\PropertyAssignment;
use App\Models\PropertyCategory;
use App\Models\PropertyOwner;
use App\Models\Role;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PropertyAreaFieldsTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_area_fields_persist_without_classifying_land_area(): void
    {
        [$admin, $adminRole] = $this->createUserWithRole('Admin');
        [$agent, $agentRole] = $this->createUserWithRole('Agent');
        $payload = $this->validPropertyPayload();

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->post(route('properties.store'), $payload)
            ->assertRedirect(route('role.property-management', ['roleSlug' => 'admin']));

        $property = Property::query()
            ->where('title', $payload['title'])
            ->firstOrFail();

        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->put(route('properties.update', ['id' => $property->id]), [
                'category_id' => $property->category_id,
                'owner_id' => $property->owner_id,
                'title' => $property->title,
                'description' => $property->description,
                'garage_spaces' => $property->garage_spaces,
                'address_id' => $property->address_id,
                'land_area' => '0.75',
                'land_area_unit' => 'acre',
                'floor_area' => '1800.25',
                'floor_area_unit' => 'sqft',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'land_area' => '0.75',
            'land_area_unit' => 'acre',
            'floor_area' => '1800.25',
            'floor_area_unit' => 'sqft',
            'approval_status' => 'pending',
        ]);
    }

    public function test_new_area_fields_require_matching_units_and_enforce_type_specific_units(): void
    {
        [$admin, $adminRole] = $this->createUserWithRole('Admin');
        $payload = array_merge($this->validPropertyPayload(), [
            'land_area' => '5',
            'floor_area' => '500.123',
            'floor_area_unit' => 'acre',
        ]);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->from(route('properties.create'))
            ->post(route('properties.store'), $payload)
            ->assertSessionHasErrors([
                'land_area_unit',
                'floor_area',
                'floor_area_unit',
            ]);

        $this->assertSame(0, Property::query()->count());

        $validPayload = array_merge($this->validPropertyPayload(), [
            'land_area' => '1.25',
            'land_area_unit' => 'hectare',
            'floor_area' => '125.50',
            'floor_area_unit' => 'sqm',
        ]);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->post(route('properties.store'), $validPayload)
            ->assertRedirect(route('role.property-management', ['roleSlug' => 'admin']));

        $this->assertDatabaseHas('properties', [
            'title' => $validPayload['title'],
            'land_area' => '1.25',
            'land_area_unit' => 'hectare',
            'floor_area' => '125.50',
            'floor_area_unit' => 'sqm',
        ]);
    }

    public function test_create_and_edit_forms_bind_the_new_area_fields_without_legacy_inputs(): void
    {
        [$admin, $adminRole] = $this->createUserWithRole('Admin');
        Role::query()->firstOrCreate([
            'name' => 'Agent',
            'guard_name' => 'web',
        ]);
        $payload = array_merge($this->validPropertyPayload(), [
            'land_area' => '3.00',
            'land_area_unit' => 'hectare',
            'floor_area' => '100.50',
            'floor_area_unit' => 'sqm',
        ]);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->post(route('properties.store'), $payload)
            ->assertRedirect(route('role.property-management', ['roleSlug' => 'admin']));

        $property = Property::query()
            ->where('title', $payload['title'])
            ->firstOrFail();
        $oldInputs = [
            'land_area' => '4.25',
            'land_area_unit' => 'acre',
            'floor_area' => '250.75',
            'floor_area_unit' => 'sqft',
        ];

        foreach ([
            route('properties.create'),
            route('role.add-property', ['roleSlug' => 'admin']),
        ] as $formUrl) {
            $this->actingAs($admin)
                ->withSession([
                    'active_role_id' => $adminRole->id,
                    '_old_input' => $oldInputs,
                ])
                ->get($formUrl)
                ->assertOk()
                ->assertSee('name="land_area"', false)
                ->assertSee('name="land_area_unit"', false)
                ->assertSee('name="floor_area"', false)
                ->assertSee('name="floor_area_unit"', false)
                ->assertSee('value="4.25"', false)
                ->assertSee('value="250.75"', false)
                ->assertSee('value="acre" selected', false)
                ->assertSee('value="sqft" selected', false)
                ->assertDontSee('name="area"', false)
                ->assertDontSee('name="area_unit"', false);
        }

        $defaultUnitsResponse = $this->actingAs($admin)
            ->withSession([
                'active_role_id' => $adminRole->id,
                '_old_input' => [],
            ])
            ->get(route('role.add-property', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee('id="land_area_unit"', false)
            ->assertSee('id="floor_area_unit"', false);

        $this->assertSame(
            2,
            substr_count($defaultUnitsResponse->getContent(), 'value="sqft" selected')
        );

        $this->actingAs($admin)
            ->withSession([
                'active_role_id' => $adminRole->id,
                '_old_input' => [],
            ])
            ->get(route('properties.edit', ['id' => $property->id]))
            ->assertOk()
            ->assertSee('name="land_area"', false)
            ->assertSee('name="land_area_unit"', false)
            ->assertSee('name="floor_area"', false)
            ->assertSee('name="floor_area_unit"', false)
            ->assertSee('value="3.00"', false)
            ->assertSee('value="100.50"', false)
            ->assertSee('value="hectare" selected', false)
            ->assertSee('value="sqm" selected', false)
            ->assertDontSee('name="area"', false)
            ->assertDontSee('name="area_unit"', false);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('properties.show', ['id' => $property->id]))
            ->assertOk()
            ->assertSee('Land Area')
            ->assertSee('3 hectare')
            ->assertSee('Floor Area')
            ->assertSee('100.5 sq m')
            ->assertDontSee('name="area"', false)
            ->assertDontSee('name="area_unit"', false);
    }

    private function createUserWithRole(string $roleName): array
    {
        $role = Role::query()->firstOrCreate([
            'name' => $roleName,
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->assignRole($role);

        return [$user, $role];
    }

    private function validPropertyPayload(): array
    {
        $suffix = Str::lower(Str::random(8));
        $category = PropertyCategory::create([
            'name' => 'Residential '.$suffix,
            'slug' => 'residential-'.$suffix,
            'is_active' => true,
        ]);
        $owner = PropertyOwner::create(['name' => 'Owner '.$suffix]);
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
        $address = Address::create([
            'ward_id' => $ward->id,
            'address_line' => 'No. 12, Golden Avenue '.$suffix,
        ]);

        return [
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'title' => 'Area workflow '.$suffix,
            'description' => 'Testing property area persistence.',
            'garage_spaces' => 1,
            'address_id' => $address->id,
            'purpose' => 'sale',
            'price' => '100000.00',
            'currency' => 'MMK',
            'listing_status' => 'available',
        ];
    }
}
