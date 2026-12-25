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

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    private PropertyCategory $category;
    private PropertyOwner $owner;
    private User $creator;
    private int $addressId;
    private string $townshipName;
    private string $districtName;
    private string $privateAddress;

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

        $this->townshipName = $township->name;
        $this->districtName = $district->name;
        $this->privateAddress = 'Private Street 12, Unit 8 '.$suffix;
        $this->addressId = Address::create([
            'ward_id' => $ward->id,
            'address_line' => $this->privateAddress,
        ])->id;
    }

    public function test_guest_homepage_renders_real_property_data_and_all_public_image_urls(): void
    {
        Storage::fake('private');

        $property = $this->createProperty('Riverside Residence', [
            ['purpose' => 'sale', 'price' => 850000, 'currency' => 'USD'],
        ]);
        $property->update([
            'land_area' => '0.75',
            'land_area_unit' => 'acre',
            'floor_area' => '1800.25',
            'floor_area_unit' => 'sqft',
        ]);
        $firstImage = $this->createImage($property, 'facade');
        $secondImage = $this->createImage($property, 'courtyard');

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('Riverside Residence')
            ->assertSee('Sign in to save Riverside Residence to My Favorites')
            ->assertSee($this->category->name)
            ->assertSee($this->townshipName)
            ->assertSee($this->districtName)
            ->assertSee('USD 850,000')
            ->assertSee('Land Area')
            ->assertSee('0.75 acre')
            ->assertSee('Floor Area')
            ->assertSee('1,800.25 sq ft')
            ->assertSee(route('public.properties.images.show', [
                'property' => $property->id,
                'media' => $firstImage->id,
            ]), false)
            ->assertDontSee($this->privateAddress)
            ->assertDontSee($this->owner->name)
            ->assertDontSee('storage/app/private', false)
            ->assertDontSee('uploads/', false);

        $featuredProperties = $this->decodePageData(
            $response->getContent(),
            'CATALOG_PROPERTIES'
        );
        $this->assertSame(
            [
                route('public.properties.images.show', [
                    'property' => $property->id,
                    'media' => $firstImage->id,
                ]),
                route('public.properties.images.show', [
                    'property' => $property->id,
                    'media' => $secondImage->id,
                ]),
            ],
            array_column($featuredProperties[0]['images'], 'url')
        );
    }

    public function test_homepage_future_projects_are_static_and_not_clickable(): void
    {
        $html = $this->get(route('home'))
            ->assertOk()
            ->getContent();

        $sectionStart = strpos($html, '<section id="futureProjects"');
        $this->assertNotFalse($sectionStart);
        $sectionEnd = strpos($html, '</section>', $sectionStart);
        $this->assertNotFalse($sectionEnd);
        $section = substr($html, $sectionStart, $sectionEnd - $sectionStart);

        $this->assertStringContainsString('Future projects', $section);
        $this->assertStringContainsString('The Canopy Estate - Modern Nature Villa', $section);
        $this->assertStringContainsString('Oak Garden Residences &amp; Community Hub', $section);
        $this->assertStringContainsString(asset('images/467846db10da78efa0a23a68a5c1270d.jpg'), $section);
        $this->assertStringContainsString(asset('images/f4c7041790926d5510b9cb7524fc2c9a.jpg'), $section);
        $this->assertStringContainsString('future-project-card', $section);
        $this->assertStringContainsString('future-project-card__image', $section);
        $this->assertStringNotContainsString('<a ', $section);
        $this->assertStringNotContainsString('href=', $section);
        $this->assertStringNotContainsString('Featured projects', $section);
    }

    public function test_homepage_property_cards_show_controls_for_multiple_photos(): void
    {
        $property = $this->createProperty('Gallery Residence');
        $firstImage = $this->createImage($property, 'facade');
        $secondImage = $this->createImage($property, 'courtyard');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Gallery Residence')
            ->assertSee(route('public.properties.images.show', [
                'property' => $property->id,
                'media' => $firstImage->id,
            ]), false)
            ->assertSee(route('public.properties.images.show', [
                'property' => $property->id,
                'media' => $secondImage->id,
            ]), false)
            ->assertSee('data-property-gallery-step="-1"', false)
            ->assertSee('data-property-gallery-step="1"', false)
            ->assertSee('data-property-gallery-dot="1"', false);
    }

    public function test_homepage_browse_all_properties_link_opens_customer_catalog(): void
    {
        $catalogUrl = route('role.properties.index', ['roleSlug' => 'customer']);
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Browse all properties')
            ->assertSee('href="'.$catalogUrl.'"', false)
            ->assertDontSee('id="regionFilterSelect"', false)
            ->assertDontSee('id="catalogCountBadge"', false)
            ->assertDontSee('id="resetFiltersBtn"', false);
    }

    public function test_homepage_category_search_loads_properties_outside_the_latest_six(): void
    {
        $commercial = PropertyCategory::create([
            'name' => 'Commercial',
            'slug' => 'commercial',
            'is_active' => true,
        ]);

        foreach (range(1, 6) as $number) {
            $property = $this->createProperty('Recent Residential '.$number);
            $property->created_at = now()->addMinutes($number);
            $property->saveQuietly();
        }

        $commercialProperty = $this->createProperty('Older Commercial Residence');
        $commercialProperty->update(['category_id' => $commercial->id]);
        $commercialProperty->created_at = now()->subYear();
        $commercialProperty->saveQuietly();

        $response = $this->get(route('home', ['category_id' => $commercial->id]))
            ->assertOk()
            ->assertSee('Older Commercial Residence')
            ->assertDontSee('Recent Residential 6');
    }

    public function test_homepage_shows_sale_and_rent_listings_on_one_property_card(): void
    {
        $property = $this->createProperty('Dual Purpose Residence', [
            ['purpose' => 'sale', 'price' => 120000, 'currency' => 'USD'],
            ['purpose' => 'rent', 'price' => 3000, 'currency' => 'EUR'],
        ]);
        $this->createImage($property, 'facade');
        $detailUrl = route('role.properties.show', [
            'roleSlug' => 'customer',
            'property' => $property->id,
        ]);

        $response = $this->get(route('home'));
        $response->assertOk()
            ->assertSee('data-purposes="rent,sale"', false)
            ->assertSee('USD 120,000')
            ->assertSee('EUR 3,000')
            ->assertSee('data-tenure-filter="BUY"', false)
            ->assertSee('data-tenure-filter="RENT"', false)
            ->assertSee('href="'.$detailUrl.'" class="estate-property-card__link"', false)
            ->assertDontSee('View Details')
            ->assertSee('id="resetFiltersBtn"', false);

        $this->assertDoesNotMatchRegularExpression(
            '/<button\b[^>]*data-property-gallery-step/',
            $response->getContent()
        );
        $this->assertSame(
            1,
            preg_match_all('/<article\\b(?=[^>]*\\bdata-catalog-card)/', $response->getContent())
        );
    }

    public function test_homepage_shows_empty_state_when_no_eligible_properties_exist(): void
    {
        $response = $this->get(route('home'))
            ->assertOk()
            ->assertSee('No eligible properties are currently available.');

        $this->assertMatchesRegularExpression(
            '/<dd\b[^>]*data-about-metric="featured-listings"[^>]*>0<\/dd>/',
            $response->getContent()
        );
        $this->assertMatchesRegularExpression(
            '/<dd\b[^>]*data-about-metric="studio-properties"[^>]*>0<\/dd>/',
            $response->getContent()
        );
        $this->assertMatchesRegularExpression(
            '/<dd\b[^>]*data-about-metric="available-listings"[^>]*>0<\/dd>/',
            $response->getContent()
        );
        $this->assertStringContainsString('data-about-metric="listing-value"', $response->getContent());
    }

    public function test_about_metrics_are_computed_from_approved_available_listings(): void
    {
        $studioCategory = PropertyCategory::create([
            'name' => 'Studio',
            'slug' => 'studio',
            'is_active' => true,
        ]);

        $featured = $this->createProperty('Featured Residence', [
            ['purpose' => 'sale', 'price' => 2500000.75, 'currency' => 'USD'],
            ['purpose' => 'rent', 'price' => 1500, 'currency' => 'EUR'],
        ]);
        $featured->update(['is_featured' => true]);

        $studio = $this->createProperty('Studio Residence', [
            ['purpose' => 'sale', 'price' => 300000, 'currency' => 'MMK'],
            ['purpose' => 'rent', 'price' => 500, 'currency' => 'USD'],
        ]);
        $studio->update([
            'category_id' => $studioCategory->id,
            'is_featured' => true,
        ]);

        $this->createProperty('Standard Residence', [
            ['purpose' => 'sale', 'price' => 2000000, 'currency' => 'MMK'],
        ]);

        $this->createProperty('Reserved Residence', [
            ['purpose' => 'sale', 'price' => 9000000, 'currency' => 'USD', 'listing_status' => 'reserved'],
        ]);

        $pending = $this->createProperty('Pending Residence', [
            ['purpose' => 'sale', 'price' => 5000000, 'currency' => 'USD'],
        ]);
        $pending->update(['approval_status' => 'pending', 'is_featured' => true]);

        $response = $this->get(route('home'))
            ->assertOk()
            ->assertSee('Available Listing Value')
            ->assertSee('EUR 1,500')
            ->assertSee('MMK 2,300,000')
            ->assertSee('USD 2,500,500.75')
            ->assertSee('Featured Listings')
            ->assertSee('Available Listings');

        $this->assertMatchesRegularExpression(
            '/<dd\b[^>]*data-about-metric="featured-listings"[^>]*>4<\/dd>/',
            $response->getContent()
        );
        $this->assertMatchesRegularExpression(
            '/<dd\b[^>]*data-about-metric="studio-properties"[^>]*>1<\/dd>/',
            $response->getContent()
        );
        $this->assertMatchesRegularExpression(
            '/<dd\b[^>]*data-about-metric="available-listings"[^>]*>5<\/dd>/',
            $response->getContent()
        );
    }

    public function test_homepage_shows_image_fallback_for_properties_without_media(): void
    {
        $this->createProperty('Residence Without Image');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Residence Without Image')
            ->assertSee('No property image available');
    }

    public function test_homepage_escapes_database_property_text(): void
    {
        $this->createProperty('<script>alert(1)</script>');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_homepage_listing_filters_apply_without_type_error(): void
    {
        $this->createProperty('Sale Residence', [
            ['purpose' => 'sale', 'price' => 500000, 'currency' => 'USD'],
        ]);
        $this->createProperty('Rent Residence', [
            ['purpose' => 'rent', 'price' => 2500, 'currency' => 'USD'],
        ]);

        $response = $this->get(route('home', [
            'purpose' => 'rent',
            'currency' => 'USD',
            'min_price' => '1000',
            'max_price' => '3000',
        ]));

        $response->assertOk()
            ->assertSee('Rent Residence')
            ->assertDontSee('Sale Residence')
            ->assertSee('value="rent" selected', false)
            ->assertSee('data-tenure-filter="RENT"', false)
            ->assertSee('<div class="mt-8 pt-5">', false)
            ->assertSee('action="'.route('role.properties.index', ['roleSlug' => 'customer']).'#propertiesCatalogGrid"', false)
            ->assertSee('href="'.url('/properties/map').'"', false)
            ->assertSee('Map Search');

        $this->assertMatchesRegularExpression(
            '/role="tab"\s+aria-selected="true"\s+data-tenure-filter="RENT"/',
            $response->getContent()
        );
    }

    public function test_homepage_shows_only_the_six_newest_properties(): void
    {
        $titles = [];
        foreach (range(1, 8) as $number) {
            $property = $this->createProperty('Residence '.$number);
            $property->created_at = '2026-01-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT).' 10:00:00';
            $property->saveQuietly();
            $titles[$number] = $property->title;
        }

        $response = $this->get(route('home'))->assertOk();
        $catalogProperties = $this->decodePageData(
            $response->getContent(),
            'CATALOG_PROPERTIES'
        );

        $this->assertCount(6, $catalogProperties);
        $this->assertSame(
            [$titles[8], $titles[7], $titles[6], $titles[5], $titles[4], $titles[3]],
            array_column($catalogProperties, 'title')
        );
    }

    /**
     * @param array<int, array<string, mixed>> $listings
     */
    private function createProperty(
        string $title,
        array $listings = [
            ['purpose' => 'sale', 'price' => 250000, 'currency' => 'MMK'],
        ]
    ): Property {
        $suffix = Str::lower(Str::random(8));
        $property = Property::create([
            'category_id' => $this->category->id,
            'owner_id' => $this->owner->id,
            'created_by' => $this->creator->id,
            'property_code' => 'PROP-'.Str::upper($suffix),
            'title' => $title,
            'slug' => 'residence-'.$suffix,
            'description' => 'Property description',
            'bedrooms' => 3,
            'bathrooms' => 2.5,
            'garage_spaces' => 1,
            'address_id' => $this->addressId,
            'approval_status' => 'approved',
            'reviewed_at' => now(),
        ]);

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

    private function createImage(Property $property, string $altText): Media
    {
        $path = 'uploads/'.Str::random(12).'.jpg';
        Storage::disk('private')->put($path, 'image-bytes');

        return $property->media()->create([
            'disk' => 'private',
            'file_path' => $path,
            'original_name' => basename($path),
            'mime_type' => 'image/jpeg',
            'file_size' => 11,
            'alt_text' => $altText,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function decodePageData(string $html, string $constant): array
    {
        $matched = preg_match(
            '/const '.$constant.' = JSON\.parse\(\'(.*?)\'\);/s',
            $html,
            $matches
        );
        $this->assertSame(1, $matched);

        $jsonString = json_decode('"'.$matches[1].'"', true, 512, JSON_THROW_ON_ERROR);

        return json_decode($jsonString, true, 512, JSON_THROW_ON_ERROR);
    }
}
