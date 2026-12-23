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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class OwnerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_agent_can_view_and_create_owners(): void
    {
        foreach (['Admin', 'Agent'] as $roleName) {
            [$user, $role] = $this->createUserWithRole($roleName);
            $roleSlug = Str::lower($roleName);

            $this->actingAs($user)
                ->withSession(['active_role_id' => $role->id])
                ->get(route('role.owners.index', ['roleSlug' => $roleSlug]))
                ->assertOk()
                ->assertSee('Owner Management')
                ->assertSee('btn-owner-primary', false);

            $this->actingAs($user)
                ->withSession(['active_role_id' => $role->id])
                ->get(route('role.owners.create', ['roleSlug' => $roleSlug]))
                ->assertOk()
                ->assertSee('btn-owner-primary', false)
                ->assertSee('name="image"', false)
                ->assertSee('enctype="multipart/form-data"', false)
                ->assertSee('URL.createObjectURL(file)', false);

            $this->actingAs($user)
                ->withSession(['active_role_id' => $role->id])
                ->post(route('role.owners.store', ['roleSlug' => $roleSlug]), [
                    'name' => $roleName.' created owner',
                    'phone' => '09123456789',
                    'email' => Str::lower($roleName).'@example.test',
                ])
                ->assertRedirect(route('role.owners.index', ['roleSlug' => $roleSlug]));
        }

        $this->assertDatabaseHas('property_owners', [
            'name' => 'Admin created owner',
            'phone' => '09123456789',
            'email' => 'admin@example.test',
        ]);
        $this->assertDatabaseHas('property_owners', [
            'name' => 'Agent created owner',
            'email' => 'agent@example.test',
        ]);
    }

    public function test_owner_profile_image_can_be_uploaded_viewed_replaced_and_deleted(): void
    {
        Storage::fake('private');
        [$admin, $adminRole] = $this->createUserWithRole('Admin');
        $session = ['active_role_id' => $adminRole->id];

        $this->actingAs($admin)
            ->withSession($session)
            ->post(route('role.owners.store', ['roleSlug' => 'admin']), [
                'name' => 'Image Owner',
                'image' => UploadedFile::fake()->create('owner.txt', 10, 'text/plain'),
            ])
            ->assertSessionHasErrors('image');

        $this->actingAs($admin)
            ->withSession($session)
            ->post(route('role.owners.store', ['roleSlug' => 'admin']), [
                'name' => 'Image Owner',
                'image' => $this->fakeOwnerProfileImage('owner.png'),
            ])
            ->assertRedirect(route('role.owners.index', ['roleSlug' => 'admin']));

        $owner = PropertyOwner::query()->where('name', 'Image Owner')->firstOrFail();
        $firstImage = $owner->profileImage();
        $this->assertNotNull($firstImage);
        $this->assertSame('private', $firstImage->disk);
        Storage::disk('private')->assertExists($firstImage->file_path);

        $imageUrl = route('role.owners.image', [
            'roleSlug' => 'admin',
            'owner' => $owner,
        ]);
        $this->actingAs($admin)
            ->withSession($session)
            ->get(route('role.owners.index', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee($imageUrl, false);

        $this->actingAs($admin)
            ->withSession($session)
            ->get($imageUrl)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->actingAs($admin)
            ->withSession($session)
            ->put(route('role.owners.update', [
                'roleSlug' => 'admin',
                'owner' => $owner,
            ]), [
                'name' => 'Image Owner',
                'image' => $this->fakeOwnerProfileImage('updated-owner.png'),
            ])
            ->assertRedirect(route('role.owners.index', ['roleSlug' => 'admin']));

        Storage::disk('private')->assertMissing($firstImage->file_path);
        $updatedImage = $owner->fresh()->profileImage();
        $this->assertNotNull($updatedImage);
        Storage::disk('private')->assertExists($updatedImage->file_path);

        $this->actingAs($admin)
            ->withSession($session)
            ->delete(route('role.owners.destroy', [
                'roleSlug' => 'admin',
                'owner' => $owner,
            ]))
            ->assertRedirect(route('role.owners.index', ['roleSlug' => 'admin']));

        Storage::disk('private')->assertMissing($updatedImage->file_path);
        $this->assertDatabaseMissing('media', ['id' => $updatedImage->id]);
    }

    public function test_customers_cannot_access_owner_management(): void
    {
        [$customer, $role] = $this->createUserWithRole('Customer');
        $session = ['active_role_id' => $role->id];

        $this->actingAs($customer)
            ->withSession($session)
            ->get(route('role.owners.index', ['roleSlug' => 'customer']))
            ->assertForbidden();

        $this->actingAs($customer)
            ->withSession($session)
            ->post(route('role.owners.store', ['roleSlug' => 'customer']), [
                'name' => 'Customer owner',
            ])
            ->assertForbidden();
    }

    public function test_only_admin_can_edit_owners_without_creator_attribution(): void
    {
        [$agent, $agentRole] = $this->createUserWithRole('Agent');
        [$admin, $adminRole] = $this->createUserWithRole('Admin');
        $owner = PropertyOwner::create(['name' => 'Shared owner']);

        $editUrl = route('role.owners.edit', ['roleSlug' => 'agent', 'owner' => $owner]);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get(route('role.owners.index', ['roleSlug' => 'agent']))
            ->assertOk()
            ->assertDontSee($editUrl)
            ->assertSee('View only');

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get(route('role.owners.edit', ['roleSlug' => 'agent', 'owner' => $owner]))
            ->assertForbidden();

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->put(route('role.owners.update', ['roleSlug' => 'agent', 'owner' => $owner]), [
                'name' => 'Agent edited owner',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.owners.index', ['roleSlug' => 'admin']))
            ->assertOk()
            ->assertSee('aria-label="Edit Shared owner"', false);

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->get(route('role.owners.edit', ['roleSlug' => 'admin', 'owner' => $owner]))
            ->assertOk()
            ->assertSee('name="image"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('URL.createObjectURL(file)', false)
            ->assertSee('Shared owner');

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->put(route('role.owners.update', ['roleSlug' => 'admin', 'owner' => $owner]), [
                'name' => 'Admin edited owner',
                'phone' => '09876543210',
                'email' => 'edited@example.test',
            ])
            ->assertRedirect(route('role.owners.index', ['roleSlug' => 'admin']));

        $this->assertDatabaseHas('property_owners', [
            'id' => $owner->id,
            'name' => 'Admin edited owner',
            'phone' => '09876543210',
            'email' => 'edited@example.test',
        ]);
    }

    public function test_owner_creation_validates_name_phone_and_email(): void
    {
        [$admin, $adminRole] = $this->createUserWithRole('Admin');

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->from(route('role.owners.create', ['roleSlug' => 'admin']))
            ->post(route('role.owners.store', ['roleSlug' => 'admin']), [
                'name' => '',
                'phone' => str_repeat('1', 21),
                'email' => 'not-an-email',
            ])
            ->assertSessionHasErrors(['name', 'phone', 'email']);

        $this->assertDatabaseCount('property_owners', 0);
    }

    public function test_agents_can_assign_existing_owners_when_authorized_to_manage_properties(): void
    {
        [$agent, $agentRole] = $this->createUserWithRole('Agent');
        [$admin] = $this->createUserWithRole('Admin');
        $owner = PropertyOwner::create(['name' => 'Existing owner']);
        $replacementOwner = PropertyOwner::create(['name' => 'Replacement owner']);
        $category = $this->createCategory();
        $address = $this->createAddress();

        $payload = [
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'title' => 'Owner assignment '.Str::random(8),
            'description' => 'A property assigned to an existing owner.',
            'garage_spaces' => 1,
            'address_id' => $address->id,
            'purpose' => 'rent',
            'price' => '1200.00',
            'currency' => 'MMK',
            'listing_status' => 'available',
        ];

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->post(route('properties.store'), $payload)
            ->assertRedirect(route('role.property-management', ['roleSlug' => 'agent']));

        $property = Property::query()->where('title', $payload['title'])->firstOrFail();
        $this->assertSame($owner->id, $property->owner_id);

        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
        ]);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->get(route('properties.edit', ['id' => $property->id]))
            ->assertOk()
            ->assertSee('value="'.$owner->id.'"', false)
            ->assertSee('value="'.$replacementOwner->id.'"', false);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->put(route('properties.update', ['id' => $property->id]), [
                'category_id' => $category->id,
                'owner_id' => $replacementOwner->id,
                'title' => $property->title,
                'description' => $property->description,
                'garage_spaces' => $property->garage_spaces,
                'address_id' => $address->id,
            ])
            ->assertRedirect();

        $this->assertSame($replacementOwner->id, $property->fresh()->owner_id);
    }

    public function test_owner_can_be_linked_to_multiple_properties(): void
    {
        [$creator] = $this->createUserWithRole('Admin');
        $owner = PropertyOwner::create(['name' => 'Multiple properties owner']);
        $category = $this->createCategory();
        $address = $this->createAddress();

        $firstProperty = $this->createProperty($creator, $owner, $category, $address);
        $secondProperty = $this->createProperty($creator, $owner, $category, $address);

        $this->assertCount(2, $owner->properties);
        $this->assertSame($owner->id, $firstProperty->owner_id);
        $this->assertSame($owner->id, $secondProperty->owner_id);
    }

    public function test_only_admin_can_delete_unlinked_owners(): void
    {
        [$agent, $agentRole] = $this->createUserWithRole('Agent');
        [$admin, $adminRole] = $this->createUserWithRole('Admin');
        $owner = PropertyOwner::create(['name' => 'Unlinked owner']);

        $this->actingAs($agent)
            ->withSession(['active_role_id' => $agentRole->id])
            ->delete(route('role.owners.destroy', ['roleSlug' => 'agent', 'owner' => $owner]))
            ->assertForbidden();

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->delete(route('role.owners.destroy', ['roleSlug' => 'admin', 'owner' => $owner]))
            ->assertRedirect(route('role.owners.index', ['roleSlug' => 'admin']));

        $this->assertDatabaseMissing('property_owners', ['id' => $owner->id]);
    }

    public function test_admin_cannot_delete_owner_linked_to_a_property_including_soft_deleted_properties(): void
    {
        [$admin, $adminRole] = $this->createUserWithRole('Admin');
        $owner = PropertyOwner::create(['name' => 'Linked owner']);
        $property = $this->createProperty(
            $admin,
            $owner,
            $this->createCategory(),
            $this->createAddress()
        );
        $property->delete();

        $this->actingAs($admin)
            ->withSession(['active_role_id' => $adminRole->id])
            ->delete(route('role.owners.destroy', ['roleSlug' => 'admin', 'owner' => $owner]))
            ->assertRedirect()
            ->assertSessionHasErrors('owner');

        $this->assertDatabaseHas('property_owners', ['id' => $owner->id]);
        $this->assertSame(1, Property::withTrashed()->where('owner_id', $owner->id)->count());
    }

    private function fakeOwnerProfileImage(string $name): UploadedFile
    {
        $content = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGP4//8/AAX+Av4N70a4AAAAAElFTkSuQmCC',
            true
        );
        $this->assertIsString($content);

        return UploadedFile::fake()->createWithContent($name, $content);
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

    private function createCategory(): PropertyCategory
    {
        $suffix = Str::lower(Str::random(8));

        return PropertyCategory::create([
            'name' => 'Residential '.$suffix,
            'slug' => 'residential-'.$suffix,
            'is_active' => true,
        ]);
    }

    private function createAddress(): Address
    {
        $suffix = Str::lower(Str::random(8));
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
            'address_line' => 'No. 12, Golden Avenue '.$suffix,
        ]);
    }

    private function createProperty(
        User $creator,
        PropertyOwner $owner,
        PropertyCategory $category,
        Address $address
    ): Property {
        $suffix = Str::lower(Str::random(10));

        return Property::create([
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'created_by' => $creator->id,
            'property_code' => 'OWN-'.$suffix,
            'title' => 'Property '.$suffix,
            'slug' => 'property-'.$suffix,
            'garage_spaces' => 0,
            'address_id' => $address->id,
            'approval_status' => 'pending',
        ]);
    }
}
