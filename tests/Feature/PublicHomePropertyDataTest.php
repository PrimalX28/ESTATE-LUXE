<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Country;
use App\Models\District;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyListing;
use App\Models\PropertyOwner;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\Ward;
use App\Services\PropertyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicHomePropertyDataTest extends TestCase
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
        $this->owner = PropertyOwner::create(['name' => 'Private Owner '.$suffix]);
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
            'address_line' => 'Private full address '.$suffix,
        ])->id;
    }

    public function test_only_approved_properties_with_available_listings_are_returned(): void
    {
        $eligible = $this->createProperty('Eligible', [
            ['purpose' => 'sale', 'listing_status' => 'AVAILABLE'],
        ]);
        $eligible->update([
            'land_area' => '0.75',
            'land_area_unit' => 'acre',
            'floor_area' => '1800.25',
            'floor_area_unit' => 'sqft',
        ]);
        $this->createProperty('Pending', [
            ['purpose' => 'sale', 'listing_status' => 'available'],
        ], ['approval_status' => 'pending', 'reviewed_at' => null]);
        $this->createProperty('Rejected', [
            ['purpose' => 'sale', 'listing_status' => 'available'],
        ], ['approval_status' => 'rejected', 'rejection_reason' => 'Not approved']);
        $this->createProperty('Unavailable', [
            ['purpose' => 'sale', 'listing_status' => 'reserved'],
        ]);

        $data = app(PropertyService::class)->getPublicHomePageProperties();

        $this->assertSame([], array_column($data['featured'], 'title'));
        $this->assertSame(['Eligible'], array_column($data['catalog'], 'title'));
        $this->assertSame($eligible->title, $data['catalog'][0]['title']);
        $this->assertSame([
            'title',
            'category',
            'township',
            'district',
            'land_area',
            'land_area_unit',
            'floor_area',
            'floor_area_unit',
            'bedrooms',
            'bathrooms',
            'is_featured',
            'purpose',
            'price',
            'currency',
            'property_id',
            'images',
            'image',
        ], array_keys($data['catalog'][0]));
        $this->assertSame('0.75', $data['catalog'][0]['land_area']);
        $this->assertSame('acre', $data['catalog'][0]['land_area_unit']);
        $this->assertSame('1800.25', $data['catalog'][0]['floor_area']);
        $this->assertSame('sqft', $data['catalog'][0]['floor_area_unit']);
        $this->assertSame($eligible->id, $data['catalog'][0]['property_id']);
        $this->assertFalse($data['catalog'][0]['is_featured']);
        $this->assertNotContains('Private full address', $data['catalog'][0]);
    }

    public function test_soft_deleted_properties_are_excluded(): void
    {
        $deleted = $this->createProperty('Soft Deleted');
        $deleted->delete();

        $data = app(PropertyService::class)->getPublicHomePageProperties();

        $this->assertSame([], $data['featured']);
        $this->assertSame([], $data['catalog']);
    }

    public function test_catalog_has_separate_listing_entries_with_each_listings_price_and_currency(): void
    {
        $this->createProperty('Dual Purpose', [
            ['purpose' => 'sale', 'price' => 100000, 'currency' => 'USD'],
            ['purpose' => 'rent', 'price' => 2500, 'currency' => 'EUR'],
        ]);

        $data = app(PropertyService::class)->getPublicHomePageProperties();

        $this->assertCount(2, $data['catalog']);
        $entries = collect($data['catalog'])->keyBy('purpose');
        $this->assertSame('100000.00', $entries['sale']['price']);
        $this->assertSame('USD', $entries['sale']['currency']);
        $this->assertSame('2500.00', $entries['rent']['price']);
        $this->assertSame('EUR', $entries['rent']['currency']);
        $this->assertSame([], $data['featured']);
    }

    public function test_featured_properties_are_persisted_and_not_capped_at_two(): void
    {
        $older = $this->createProperty('Older', [
            ['purpose' => 'sale', 'price' => 100000, 'currency' => 'MMK'],
            ['purpose' => 'rent', 'price' => 1000, 'currency' => 'MMK'],
        ], ['is_featured' => true]);
        $newer = $this->createProperty('Newer', overrides: ['is_featured' => true]);
        $sameTimestamp = $this->createProperty('Same Timestamp', overrides: ['is_featured' => true]);
        $this->setCreatedAt($older, '2026-01-01 10:00:00');
        $this->setCreatedAt($newer, '2026-02-01 10:00:00');
        $this->setCreatedAt($sameTimestamp, '2026-02-01 10:00:00');

        $data = app(PropertyService::class)->getPublicHomePageProperties();

        $this->assertSame(
            ['Same Timestamp', 'Newer', 'Older'],
            array_column($data['featured'], 'title')
        );
        $this->assertCount(3, $data['featured']);
        $this->assertSame(
            ['Same Timestamp', 'Newer', 'Older', 'Older'],
            array_column($data['catalog'], 'title')
        );
    }

    public function test_homepage_badges_only_explicitly_featured_eligible_properties(): void
    {
        $this->createProperty('Featured One', overrides: ['is_featured' => true]);
        $this->createProperty('Featured Two', overrides: ['is_featured' => true]);
        $this->createProperty('Featured Three', overrides: ['is_featured' => true]);
        $this->createProperty('Ordinary Property');

        $response = $this->get(route('home'))->assertOk();
        $page = $response->getContent();

        $this->assertSame(3, substr_count($page, '>Featured</span>'));
        $response->assertSee('Featured One')
            ->assertSee('Featured Two')
            ->assertSee('Featured Three')
            ->assertSee('Ordinary Property');
    }

    /**
     * @param array<int, array<string, mixed>> $listings
     * @param array<string, mixed> $overrides
     */
    private function createProperty(
        string $title,
        array $listings = [
            ['purpose' => 'sale', 'listing_status' => 'available'],
        ],
        array $overrides = []
    ): Property {
        $suffix = Str::lower(Str::random(8));
        $property = Property::create(array_merge([
            'category_id' => $this->category->id,
            'owner_id' => $this->owner->id,
            'created_by' => $this->creator->id,
            'property_code' => 'PROP-'.Str::upper($suffix),
            'title' => $title,
            'slug' => 'property-'.$suffix,
            'description' => 'Property description',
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

    private function setCreatedAt(Property $property, string $createdAt): void
    {
        $property->created_at = $createdAt;
        $property->saveQuietly();
    }
}
