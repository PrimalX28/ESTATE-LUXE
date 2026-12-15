<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Country;
use App\Models\District;
use App\Models\Media;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyOwner;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicPropertyImageTest extends TestCase
{
    use RefreshDatabase;

    private PropertyCategory $category;
    private PropertyOwner $owner;
    private User $creator;
    private int $addressId;

    protected function setUp(): void
    {
        parent::setUp();

        $suffix = Str::lower(Str::random(8));
        $this->category = PropertyCategory::create([
            'name' => 'Residence '.$suffix,
            'slug' => 'residence-'.$suffix,
            'is_active' => true,
        ]);
        $this->owner = PropertyOwner::create(['name' => 'Owner '.$suffix]);
        $this->creator = User::factory()->create();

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
        $this->addressId = Address::create([
            'ward_id' => $ward->id,
            'address_line' => 'Private address '.$suffix,
        ])->id;
    }

    public function test_guest_can_view_an_image_for_an_eligible_property(): void
    {
        Storage::fake('private');

        $property = $this->createProperty();
        $contents = 'eligible-property-image';
        $image = $this->createMedia($property, 'image/jpeg', $contents);

        $response = $this->get($this->imageUrl($property, $image));

        $response->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame($contents, $response->streamedContent());
    }

    public function test_property_eligibility_is_rechecked_for_each_request(): void
    {
        Storage::fake('private');

        $property = $this->createProperty();
        $image = $this->createMedia($property);
        $url = $this->imageUrl($property, $image);

        $this->get($url)->assertOk();

        $property->listings()->update(['listing_status' => 'reserved']);

        $this->get($url)->assertNotFound();
    }

    public function test_pending_and_rejected_properties_are_not_accessible(): void
    {
        Storage::fake('private');

        $pending = $this->createProperty([
            'approval_status' => 'pending',
            'reviewed_at' => null,
        ]);
        $rejected = $this->createProperty([
            'approval_status' => 'rejected',
            'rejection_reason' => 'Not approved',
        ]);
        $pendingImage = $this->createMedia($pending);
        $rejectedImage = $this->createMedia($rejected);

        $this->get($this->imageUrl($pending, $pendingImage))->assertNotFound();
        $this->get($this->imageUrl($rejected, $rejectedImage))->assertNotFound();
    }

    public function test_soft_deleted_property_image_is_not_accessible(): void
    {
        Storage::fake('private');

        $property = $this->createProperty();
        $image = $this->createMedia($property);
        $property->delete();

        $this->get($this->imageUrl($property, $image))->assertNotFound();
    }

    public function test_property_with_no_available_listing_image_is_not_accessible(): void
    {
        Storage::fake('private');

        $property = $this->createProperty([], [
            ['purpose' => 'sale', 'listing_status' => 'reserved'],
        ]);
        $image = $this->createMedia($property);

        $this->get($this->imageUrl($property, $image))->assertNotFound();
    }

    public function test_media_from_another_property_cannot_be_retrieved(): void
    {
        Storage::fake('private');

        $requestedProperty = $this->createProperty();
        $otherProperty = $this->createProperty();
        $otherPropertyImage = $this->createMedia($otherProperty);

        $this->get($this->imageUrl($requestedProperty, $otherPropertyImage))
            ->assertNotFound();
    }

    public function test_unsupported_image_mime_type_is_not_served(): void
    {
        Storage::fake('private');

        $property = $this->createProperty();
        $image = $this->createMedia($property, 'image/gif');

        $this->get($this->imageUrl($property, $image))->assertNotFound();
    }

    public function test_images_on_non_private_disks_are_not_served(): void
    {
        Storage::fake('private');
        Storage::fake('public');

        $property = $this->createProperty();
        $image = $this->createMedia($property, 'image/jpeg', 'public-image-content', 'public');

        $this->get($this->imageUrl($property, $image))->assertNotFound();
    }

    public function test_missing_image_file_is_not_served(): void
    {
        Storage::fake('private');

        $property = $this->createProperty();
        $image = $this->createMedia($property, 'image/jpeg', null);

        $this->get($this->imageUrl($property, $image))->assertNotFound();
    }

    /**
     * @param array<string, mixed> $overrides
     * @param array<int, array<string, mixed>> $listings
     */
    private function createProperty(
        array $overrides = [],
        array $listings = [
            ['purpose' => 'sale', 'listing_status' => 'available'],
        ]
    ): Property {
        $suffix = Str::lower(Str::random(8));
        $property = Property::create(array_merge([
            'category_id' => $this->category->id,
            'owner_id' => $this->owner->id,
            'created_by' => $this->creator->id,
            'property_code' => 'PROP-'.Str::upper($suffix),
            'title' => 'Residence '.$suffix,
            'slug' => 'residence-'.$suffix,
            'description' => 'Property description',
            'area' => 1800,
            'area_unit' => 'sqft',
            'bedrooms' => 3,
            'bathrooms' => 2.5,
            'garage_spaces' => 1,
            'address_id' => $this->addressId,
            'approval_status' => 'approved',
            'reviewed_at' => now(),
        ], $overrides));

        foreach ($listings as $listing) {
            $property->listings()->create(array_merge([
                'purpose' => 'sale',
                'price' => 250000,
                'currency' => 'MMK',
                'listing_status' => 'available',
            ], $listing));
        }

        return $property;
    }

    private function createMedia(
        Property $property,
        string $mimeType = 'image/jpeg',
        ?string $contents = 'private-image-content',
        string $disk = 'private'
    ): Media {
        $path = 'uploads/'.Str::random(12).'.img';

        if ($contents !== null) {
            Storage::disk($disk)->put($path, $contents);
        }

        return $property->media()->create([
            'disk' => $disk,
            'file_path' => $path,
            'original_name' => 'private-original-name.img',
            'mime_type' => $mimeType,
            'file_size' => $contents === null ? 0 : strlen($contents),
        ]);
    }

    private function imageUrl(Property $property, Media $media): string
    {
        return route('public.properties.images.show', [
            'property' => $property->id,
            'media' => $media->id,
        ]);
    }
}
