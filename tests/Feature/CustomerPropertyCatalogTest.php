<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\AgencySetting;
use App\Models\Country;
use App\Models\District;
use App\Models\Favorite;
use App\Models\Feature;
use App\Models\Inquiry;
use App\Models\Media;
use App\Models\Property;
use App\Models\PropertyAssignment;
use App\Models\PropertyCategory;
use App\Models\PropertyListing;
use App\Models\PropertyOwner;
use App\Models\PropertyType;
use App\Models\Role;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\Ward;
use App\Repositories\InquiryRepository;
use App\Support\CustomerRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CustomerPropertyCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        config([
            'services.recaptcha.site_key' => 'test-site-key',
            'services.recaptcha.secret_key' => 'test-secret-key',
        ]);

        Http::fake(function ($request) {
            $token = (string) ($request->data()['response'] ?? '');

            return Http::response([
                'success' => ! str_contains($token, 'invalid'),
                'score' => 0.9,
                'action' => 'customer_inquiry',
                'challenge_ts' => now()->subSeconds(10)->toIso8601String(),
            ]);
        });
    }

    public function test_catalog_and_detail_routes_are_limited_to_authenticated_customers(): void
    {
        $property = $this->createProperty(['title' => 'Accessible Residence']);

        $this->get(route('role.properties.index', ['roleSlug' => 'customer']))
            ->assertRedirect(route('login'));

        $customer = $this->createUserWithRole(CustomerRole::NAME);

        $this->actingAs($customer)
            ->get(route('role.properties.index', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee('class="customer-footer"', false);

        $this->actingAs($customer)
            ->get(route('role.properties.show', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]))
            ->assertOk()
            ->assertSee('class="customer-footer"', false);

        // The legacy super-admin role is intentionally not an exposed business
        // role slug, so it resolves as an unknown route rather than a role URL.
        $legacySuperAdmin = $this->createUserWithRole('super-admin');

        $this->actingAsWithFreshSession($legacySuperAdmin)
            ->get(route('role.properties.index', ['roleSlug' => 'super-admin']))
            ->assertNotFound();

        $admin = $this->createUserWithRole('Admin');

        $this->actingAsWithFreshSession($admin)
            ->get(route('role.properties.index', ['roleSlug' => 'admin']))
            ->assertForbidden();

        $agent = $this->createUserWithRole('Agent');

        $this->actingAsWithFreshSession($agent)
            ->get(route('role.properties.index', ['roleSlug' => 'agent']))
            ->assertForbidden();
    }

    public function test_customer_detail_gallery_uses_sort_order_without_repeating_primary_cover(): void
    {
        Storage::fake('private');
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $property = $this->createProperty(['title' => 'Reorderable Detail Gallery']);
        $firstInOrder = $property->media()->create([
            'disk' => 'private',
            'file_path' => 'uploads/customer-order-first.jpg',
            'original_name' => 'first.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 1,
            'is_primary' => false,
            'sort_order' => 0,
        ]);
        $secondInOrder = $property->media()->create([
            'disk' => 'private',
            'file_path' => 'uploads/customer-order-second.jpg',
            'original_name' => 'second.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 1,
            'is_primary' => false,
            'sort_order' => 1,
        ]);
        $primary = $property->media()->create([
            'disk' => 'private',
            'file_path' => 'uploads/customer-order-primary.jpg',
            'original_name' => 'primary.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 1,
            'is_primary' => true,
            'sort_order' => 2,
        ]);
        $coverUrl = route('role.properties.images.show', [
            'roleSlug' => 'customer',
            'property' => $property->id,
            'media' => $primary->id,
        ]);

        $response = $this->actingAs($customer)
            ->get(route('role.properties.show', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]))
            ->assertOk()
            ->assertSee($coverUrl, false);

        $galleryStart = strpos($response->getContent(), 'id="gallery-heading"');
        $this->assertNotFalse($galleryStart);
        $coverPosition = strpos($response->getContent(), $coverUrl);
        $this->assertNotFalse($coverPosition);
        $this->assertLessThan($galleryStart, $coverPosition);
        $galleryHtml = substr($response->getContent(), $galleryStart);
        $firstUrl = route('role.properties.images.show', [
            'roleSlug' => 'customer',
            'property' => $property->id,
            'media' => $firstInOrder->id,
        ]);
        $secondUrl = route('role.properties.images.show', [
            'roleSlug' => 'customer',
            'property' => $property->id,
            'media' => $secondInOrder->id,
        ]);

        $this->assertLessThan(strpos($galleryHtml, $secondUrl), strpos($galleryHtml, $firstUrl));
        $this->assertStringNotContainsString($coverUrl, $galleryHtml);
    }

    public function test_catalog_only_lists_approved_properties_with_an_available_listing(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);

        $this->createProperty(['title' => 'Approved Available Mansion']);
        $this->createProperty([
            'title' => 'Approved Available With Two Listings',
        ], [
            ['purpose' => 'sale', 'listing_status' => 'available'],
            ['purpose' => 'rent', 'listing_status' => 'reserved'],
        ]);
        $this->createProperty([
            'title' => 'Approved Uppercase Available Villa',
        ], [
            ['purpose' => 'sale', 'listing_status' => 'AVAILABLE'],
        ]);
        $this->createProperty([
            'title' => 'Approved Without Any Listing',
        ], []);

        $this->actingAs($customer)
            ->get(route('role.properties.index', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee('Approved Available Mansion')
            ->assertSee('Approved Available With Two Listings')
            ->assertSee('Approved Uppercase Available Villa')
            ->assertDontSee('Approved Without Any Listing');
    }

    public function test_catalog_renders_database_values_and_shared_homepage_navigation(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $property = $this->createProperty([
            'title' => 'Database Catalog Residence',
            'land_area' => '0.75',
            'land_area_unit' => 'acre',
            'floor_area' => '1800.25',
            'floor_area_unit' => 'sqft',
            'bedrooms' => 4,
            'bathrooms' => 2.5,
        ], [
            ['purpose' => 'sale', 'price' => 987654, 'currency' => 'EUR'],
        ]);
        $property->address()->update(['address_line' => '18 Riverside Avenue']);

        $this->actingAs($customer)
            ->get(route('role.properties.index', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee('Database Catalog Residence')
            ->assertSee($property->category()->value('name'))
            ->assertSee('18 Riverside Avenue')
            ->assertSee('EUR 987,654')
            ->assertSee('Land Area: 0.75 acre')
            ->assertSee('Floor Area: 1,800.25 sq ft')
            ->assertSee(route('role.properties.show', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]), false)
            ->assertSee('id="mainHeader"', false)
            ->assertSee('id="mobileMenuToggle"', false)
            ->assertDontSee('The Obsidian Glass Villa');

        $this->actingAs($customer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('id="mainHeader"', false)
            ->assertSee('id="mobileMenuToggle"', false);
    }

    public function test_catalog_footer_uses_configured_agency_brand_and_contact_details(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $address = $this->createAddress();
        $address->update(['address_line' => '12 Golden Avenue']);
        AgencySetting::create([
            'id' => 1,
            'agency_name' => 'Configured Realty',
            'profile_image_path' => 'agency/configured-logo.webp',
            'email' => 'hello@example.test',
            'phone' => '+1 (555) 010-1234',
            'address_id' => $address->id,
        ]);

        $this->actingAs($customer)
            ->get(route('role.properties.index', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee('class="customer-footer"', false)
            ->assertSee('Configured Realty')
            ->assertSee(route('agency.profile-image'), false)
            ->assertSee('mailto:hello@example.test', false)
            ->assertSee('tel:+15550101234', false)
            ->assertSee('12 Golden Avenue')
            ->assertSee('Back to Top');
    }

    public function test_customer_can_save_and_remove_a_property_from_my_favorites(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $property = $this->createProperty(['title' => 'Favorite Residence']);
        $property->address()->update(['address_line' => '']);
        $townshipName = $property->address->ward->township->name;
        $catalogUrl = route('role.properties.index', ['roleSlug' => 'customer']);
        $storeUrl = route('role.properties.favorites.store', [
            'roleSlug' => 'customer',
            'property' => $property->id,
        ]);
        $destroyUrl = route('role.properties.favorites.destroy', [
            'roleSlug' => 'customer',
            'property' => $property->id,
        ]);

        $this->actingAs($customer)
            ->from($catalogUrl)
            ->post($storeUrl)
            ->assertRedirect($catalogUrl);
        $this->actingAs($customer)
            ->from($catalogUrl)
            ->post($storeUrl)
            ->assertRedirect($catalogUrl);

        $this->assertSame(
            1,
            Favorite::query()
                ->where('user_id', $customer->id)
                ->where('property_id', $property->id)
                ->count()
        );

        $this->actingAs($customer)
            ->get($catalogUrl)
            ->assertOk()
            ->assertSee('aria-pressed="true"', false)
            ->assertSee($destroyUrl, false);
        $this->actingAs($customer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Favorite Residence')
            ->assertSee('aria-pressed="true"', false)
            ->assertSee($destroyUrl, false);

        $favoritesUrl = route('role.favorites.index', ['roleSlug' => 'customer']);
        $this->actingAs($customer)
            ->get($favoritesUrl)
            ->assertOk()
            ->assertSee('Favorite Residence')
            ->assertSee($townshipName)
            ->assertDontSee('Location on request')
            ->assertSee('Remove Favorite Residence from My Favorites');

        $this->actingAs($customer)
            ->from($favoritesUrl)
            ->delete($destroyUrl)
            ->assertRedirect($favoritesUrl);

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $customer->id,
            'property_id' => $property->id,
        ]);
        $this->actingAs($customer)
            ->get($favoritesUrl)
            ->assertOk()
            ->assertSee('No favorites yet');
    }

    public function test_favorite_toggle_can_update_the_card_without_a_page_redirect(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $property = $this->createProperty(['title' => 'Ajax Favorite Residence']);
        $favoriteUrl = route('role.properties.favorites.store', [
            'roleSlug' => 'customer',
            'property' => $property->id,
        ]);
        $unfavoriteUrl = route('role.properties.favorites.destroy', [
            'roleSlug' => 'customer',
            'property' => $property->id,
        ]);

        $this->actingAs($customer)
            ->postJson($favoriteUrl)
            ->assertOk()
            ->assertJsonPath('is_favorite', true);

        $this->actingAs($customer)
            ->deleteJson($unfavoriteUrl)
            ->assertOk()
            ->assertJsonPath('is_favorite', false);

        $this->assertDatabaseMissing('favorites', [
            'user_id' => $customer->id,
            'property_id' => $property->id,
        ]);
    }

    public function test_customer_cannot_favorite_unavailable_property_or_remove_another_customers_favorite(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $anotherCustomer = $this->createUserWithRole(CustomerRole::NAME);
        $property = $this->createProperty(['title' => 'Unavailable Residence'], [
            ['purpose' => 'sale', 'listing_status' => 'reserved'],
        ]);
        $otherFavorite = Favorite::query()->create([
            'user_id' => $anotherCustomer->id,
            'property_id' => $property->id,
        ]);

        $this->actingAs($customer)
            ->post(route('role.properties.favorites.store', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]))
            ->assertNotFound();

        $this->actingAs($customer)
            ->delete(route('role.properties.favorites.destroy', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]))
            ->assertRedirect();

        $this->assertDatabaseHas('favorites', [
            'id' => $otherFavorite->id,
            'user_id' => $anotherCustomer->id,
            'property_id' => $property->id,
        ]);
    }

    public function test_catalog_search_matches_property_code_and_address(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $codeMatch = $this->createProperty([
            'title' => 'Property Code Match Residence',
            'property_code' => 'ELX-CODE-778899',
        ]);
        $addressMatch = $this->createProperty([
            'title' => 'Address Match Residence',
        ]);
        $addressMatch->address()->update(['address_line' => '88 Riverside Boulevard']);
        $addressMatch->address->ward->township->update(['name' => 'Mayangone Township']);
        $this->createProperty(['title' => 'Unrelated Search Residence']);

        $this->actingAs($customer)
            ->get(route('role.properties.index', [
                'roleSlug' => 'customer',
                'search' => $codeMatch->property_code,
            ]))
            ->assertOk()
            ->assertSee('Property Code Match Residence')
            ->assertDontSee('Address Match Residence')
            ->assertDontSee('Unrelated Search Residence')
            ->assertSee('action="'.route('role.properties.index', ['roleSlug' => 'customer']).'#propertiesCatalogGrid"', false);

        $this->actingAs($customer)
            ->get(route('role.properties.index', [
                'roleSlug' => 'customer',
                'search' => 'Riverside Boulevard',
            ]))
            ->assertOk()
            ->assertSee('Address Match Residence')
            ->assertDontSee('Property Code Match Residence')
            ->assertDontSee('Unrelated Search Residence');

        $this->actingAs($customer)
            ->get(route('role.properties.index', [
                'roleSlug' => 'customer',
                'search' => 'Mayangone',
            ]))
            ->assertOk()
            ->assertSee('Address Match Residence')
            ->assertDontSee('Property Code Match Residence')
            ->assertDontSee('Unrelated Search Residence');
    }

    public function test_catalog_renders_the_primary_stored_property_image(): void
    {
        Storage::fake('private');

        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $property = $this->createProperty(['title' => 'Stored Image Catalog Residence']);
        $this->attachImage($property, 'uploads/catalog-secondary.jpg', ['sort_order' => 2]);
        $primary = $this->attachImage($property, 'uploads/catalog-primary.jpg', [
            'is_primary' => true,
            'sort_order' => 1,
        ]);
        $primaryUrl = $this->propertyImageUrl($property, $primary);

        $this->actingAs($customer)
            ->get(route('role.properties.index', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee('Stored Image Catalog Residence')
            ->assertSee($primaryUrl, false);

        $this->actingAs($customer)
            ->get($primaryUrl)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_detail_page_renders_stored_property_images_in_media_order(): void
    {
        Storage::fake('private');

        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $property = $this->createProperty(['title' => 'Stored Image Detail Residence']);
        $secondary = $this->attachImage($property, 'uploads/detail-secondary.jpg', ['sort_order' => 2]);
        $primary = $this->attachImage($property, 'uploads/detail-primary.jpg', [
            'is_primary' => true,
            'sort_order' => 1,
        ]);
        $primaryUrl = $this->propertyImageUrl($property, $primary);
        $secondaryUrl = $this->propertyImageUrl($property, $secondary);

        $this->actingAs($customer)
            ->get(route('role.properties.show', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]))
            ->assertOk()
            ->assertSeeInOrder([$primaryUrl, $secondaryUrl], false);

        $this->actingAs($customer)
            ->get($secondaryUrl)
            ->assertOk();
    }

    public function test_catalog_and_detail_keep_the_placeholder_when_a_property_has_no_images(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $property = $this->createProperty(['title' => 'Placeholder Residence']);

        $this->actingAs($customer)
            ->get(route('role.properties.index', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee('Placeholder Residence')
            ->assertSee('property-photo', false);

        $this->actingAs($customer)
            ->get(route('role.properties.show', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]))
            ->assertOk()
            ->assertSee('cpd-visual', false)
            ->assertDontSee('Property gallery');
    }

    public function test_customers_cannot_retrieve_images_from_ineligible_properties(): void
    {
        Storage::fake('private');

        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $pending = $this->createProperty([
            'approval_status' => 'pending',
            'reviewed_at' => null,
        ]);
        $pendingImage = $this->attachImage($pending, 'uploads/pending-property.jpg');

        $reserved = $this->createProperty([], [
            ['purpose' => 'sale', 'listing_status' => 'reserved'],
        ]);
        $reservedImage = $this->attachImage($reserved, 'uploads/reserved-property.jpg');

        foreach ([
            $this->propertyImageUrl($pending, $pendingImage),
            $this->propertyImageUrl($reserved, $reservedImage),
        ] as $ineligibleUrl) {
            $this->actingAs($customer)
                ->get($ineligibleUrl)
                ->assertNotFound();
        }

        $eligible = $this->createProperty(['title' => 'Eligible Image Residence']);
        $eligibleImage = $this->attachImage($eligible, 'uploads/eligible-property.jpg');

        $this->actingAs($customer)
            ->get($this->propertyImageUrl($eligible, $eligibleImage))
            ->assertOk();

        $this->actingAs($customer)
            ->get($this->propertyImageUrl($eligible, $pendingImage))
            ->assertNotFound();
    }

    public function test_private_documents_on_eligible_properties_are_not_exposed_as_images(): void
    {
        Storage::fake('private');

        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $property = $this->createProperty(['title' => 'Document Safe Residence']);
        $documentPath = 'uploads/private-property-document.pdf';
        Storage::disk('private')->put($documentPath, '%PDF-1.4 private document');

        $document = $property->media()->create([
            'disk' => 'private',
            'file_path' => $documentPath,
            'original_name' => 'private-property-document.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 27,
        ]);
        $documentUrl = $this->propertyImageUrl($property, $document);

        $this->actingAs($customer)
            ->get($documentUrl)
            ->assertNotFound();

        $this->actingAs($customer)
            ->get(route('role.properties.show', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]))
            ->assertOk()
            ->assertDontSee($documentUrl, false)
            ->assertDontSee('private-property-document.pdf', false);
    }

    public function test_catalog_applies_category_listing_price_and_specification_filters(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $matching = $this->createProperty([
            'title' => 'Filtered Rental Residence',
            'bedrooms' => 4,
            'bathrooms' => 3,
        ], [
            ['purpose' => 'rent', 'price' => 450000, 'currency' => 'MMK'],
        ]);
        $this->createProperty([
            'title' => 'Filtered Sale Residence',
            'category_id' => $matching->category_id,
            'bedrooms' => 5,
            'bathrooms' => 4,
        ], [
            ['purpose' => 'sale', 'price' => 900000, 'currency' => 'MMK'],
        ]);

        $this->actingAs($customer)
            ->get(route('role.properties.index', [
                'roleSlug' => 'customer',
                'category_id' => $matching->category_id,
                'purpose' => 'rent',
                'currency' => 'MMK',
                'min_price' => 400000,
                'max_price' => 500000,
                'min_bedrooms' => 4,
                'min_bathrooms' => 3,
            ]))
            ->assertOk()
            ->assertSee('Filtered Rental Residence')
            ->assertDontSee('Filtered Sale Residence')
            ->assertSee('name="min_price"', false)
            ->assertSee('type="radio" name="category_id" value="'.$matching->category_id.'" data-filter-category-label=', false)
            ->assertSee(
                'data-filter-category-label="'.PropertyCategory::query()->findOrFail($matching->category_id)->name.'" checked',
                false
            )
            ->assertSee('type="radio" name="currency" value="MMK" data-filter-currency-label="MMK" checked', false)
            ->assertSee('type="radio" name="min_bedrooms" value="4" checked', false)
            ->assertSee('type="radio" name="min_bathrooms" value="3" checked', false)
            ->assertSee('data-filter-summary="price">MMK 400,000 - 500,000</span>', false)
            ->assertSee('data-filter-summary="beds-baths">4+ Beds, 3+ Baths</span>', false)
            ->assertSee('href="'.url('/properties/map').'"', false)
            ->assertDontSee('href="'.url('/properties/map').'" aria-current="page"', false)
            ->assertSee('Map Search')
            ->assertSee(
                'data-filter-summary="category">'.PropertyCategory::query()->findOrFail($matching->category_id)->name.'</span>',
                false
            );
    }

    public function test_catalog_returns_validation_feedback_for_invalid_price_and_filter_combinations(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $this->createProperty([], [
            ['purpose' => 'sale', 'price' => 1000, 'currency' => 'MMK'],
        ]);
        $indexUrl = route('role.properties.index', ['roleSlug' => 'customer']);

        $this->actingAs($customer)
            ->from($indexUrl)
            ->get(route('role.properties.index', [
                'roleSlug' => 'customer',
                'min_price' => 100,
            ]))
            ->assertSessionHasErrors('currency');

        $this->actingAs($customer)
            ->from($indexUrl)
            ->get(route('role.properties.index', [
                'roleSlug' => 'customer',
                'currency' => 'MMK',
                'min_price' => 500,
                'max_price' => 100,
            ]))
            ->assertSessionHasErrors('max_price');

        $this->actingAs($customer)
            ->from($indexUrl)
            ->get(route('role.properties.index', [
                'roleSlug' => 'customer',
                'currency' => 'ZZZ',
                'min_price' => 100,
            ]))
            ->assertSessionHasErrors('currency');

        $this->actingAs($customer)
            ->from($indexUrl)
            ->get(route('role.properties.index', [
                'roleSlug' => 'customer',
                'purpose' => 'lease',
            ]))
            ->assertSessionHasErrors('purpose');

        $this->actingAs($customer)
            ->from($indexUrl)
            ->get(route('role.properties.index', [
                'roleSlug' => 'customer',
                'sort' => 'invalid',
            ]))
            ->assertSessionHasErrors('sort');
    }

    public function test_catalog_uses_database_pagination_and_keeps_query_filters(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);

        for ($index = 1; $index <= 10; $index++) {
            $this->createProperty([
                'title' => 'Paginated Residence '.$index,
            ]);
        }

        $this->actingAs($customer)
            ->get(route('role.properties.index', [
                'roleSlug' => 'customer',
                'search' => 'Paginated Residence',
                'purpose' => 'sale',
                'page' => 2,
            ]))
            ->assertOk()
            ->assertSee('Showing')
            ->assertSee('10–10')
            ->assertSee('Paginated Residence')
            ->assertSee('search=Paginated')
            ->assertSee('purpose=sale')
            ->assertSee('page=1', false);
    }

    public function test_catalog_can_sort_listings_by_price_in_the_selected_currency(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $lowerPriced = $this->createProperty([
            'title' => 'Lower Priced Residence',
        ], [
            ['purpose' => 'sale', 'price' => 200000, 'currency' => 'MMK'],
        ]);
        $this->createProperty([
            'title' => 'Higher Priced Residence',
            'category_id' => $lowerPriced->category_id,
        ], [
            ['purpose' => 'sale', 'price' => 900000, 'currency' => 'MMK'],
        ]);

        $this->actingAs($customer)
            ->get(route('role.properties.index', [
                'roleSlug' => 'customer',
                'currency' => 'MMK',
                'sort' => 'price-asc',
            ]))
            ->assertOk()
            ->assertSee('<option value="price-asc"', false)
            ->assertSee('<option value="price-desc"', false)
            ->assertSeeInOrder([
                'Lower Priced Residence',
                'Higher Priced Residence',
            ]);
    }

    public function test_catalog_shows_sort_choices_and_requires_currency_for_price_sorting(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);

        $this->actingAs($customer)
            ->get(route('role.properties.index', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee('<option value="newest"', false)
            ->assertSee('<option value="oldest"', false)
            ->assertSee('<option value="price-asc" disabled>', false)
            ->assertSee('<option value="price-desc" disabled>', false);
    }

    public function test_catalog_can_sort_listings_from_oldest_to_newest(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $olderProperty = $this->createProperty([
            'title' => 'Older Residence',
        ]);
        $newerProperty = $this->createProperty([
            'title' => 'Newer Residence',
            'category_id' => $olderProperty->category_id,
        ]);
        $olderProperty->forceFill(['created_at' => now()->subDay()])->save();
        $newerProperty->forceFill(['created_at' => now()])->save();

        $this->actingAs($customer)
            ->get(route('role.properties.index', [
                'roleSlug' => 'customer',
                'sort' => 'oldest',
            ]))
            ->assertOk()
            ->assertSeeInOrder([
                'Older Residence',
                'Newer Residence',
            ]);
    }

    public function test_catalog_excludes_pending_and_rejected_properties(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);

        $this->createProperty(['title' => 'Visible Approved Residence']);
        $this->createProperty([
            'title' => 'Hidden Pending Residence',
            'approval_status' => 'pending',
            'reviewed_at' => null,
        ]);
        $this->createProperty([
            'title' => 'Hidden Rejected Residence',
            'approval_status' => 'rejected',
            'rejection_reason' => 'Incomplete documentation.',
        ]);

        $this->actingAs($customer)
            ->get(route('role.properties.index', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee('Visible Approved Residence')
            ->assertDontSee('Hidden Pending Residence')
            ->assertDontSee('Hidden Rejected Residence');
    }

    public function test_catalog_excludes_reserved_sold_and_rented_listings(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);

        $this->createProperty(['title' => 'Available Residence For Customers']);

        foreach ([
            'reserved' => 'Hidden Reserved Residence',
            'sold' => 'Hidden Sold Residence',
            'rented' => 'Hidden Rented Residence',
        ] as $status => $title) {
            $this->createProperty(['title' => $title], [
                ['purpose' => 'sale', 'listing_status' => $status],
            ]);
        }

        $this->actingAs($customer)
            ->get(route('role.properties.index', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee('Available Residence For Customers')
            ->assertDontSee('Hidden Reserved Residence')
            ->assertDontSee('Hidden Sold Residence')
            ->assertDontSee('Hidden Rented Residence');
    }

    public function test_catalog_and_detail_exclude_soft_deleted_properties(): void
    {
        Storage::fake('private');

        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $this->createProperty(['title' => 'Visible Active Residence']);
        $deleted = $this->createProperty(['title' => 'Soft Deleted Residence']);
        $deletedImage = $this->attachImage($deleted, 'uploads/soft-deleted-property.jpg');
        $deleted->delete();

        $this->actingAs($customer)
            ->get(route('role.properties.index', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee('Visible Active Residence')
            ->assertDontSee('Soft Deleted Residence');

        $this->actingAs($customer)
            ->get(route('role.properties.show', [
                'roleSlug' => 'customer',
                'property' => $deleted->id,
            ]))
            ->assertNotFound();

        $this->actingAs($customer)
            ->get($this->propertyImageUrl($deleted, $deletedImage))
            ->assertNotFound();
    }

    public function test_customer_can_view_an_eligible_property_detail_without_private_data(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $agent = $this->createUserWithRole('Agent');

        $property = $this->createProperty([
            'title' => 'Eligible Detail Residence',
            'description' => 'A calm residence with a private garden.',
            'land_area' => '0.25',
            'land_area_unit' => 'hectare',
            'floor_area' => '2200.00',
            'floor_area_unit' => 'sqft',
        ]);
        $propertyType = PropertyType::create([
            'property_category_id' => $property->category_id,
            'name' => 'Garden Villa',
            'slug' => 'garden-villa',
            'is_active' => true,
        ]);
        $property->update(['property_type_id' => $propertyType->id]);
        $property->owner()->update(['name' => 'Confidential Owner Name']);
        $property->creator()->update([
            'name' => 'Confidential Creator Name',
            'email' => 'confidential.creator@example.test',
        ]);
        $agent->forceFill([
            'name' => 'Assigned Residence Agent',
            'email' => 'assigned.agent@example.test',
            'phone' => '+95 9 123 456 789',
        ])->save();
        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => User::factory()->create()->id,
            'assigned_at' => now(),
        ]);

        $feature = Feature::create([
            'name' => 'Private Garden',
            'description' => 'Landscaped garden.',
            'is_active' => true,
        ]);
        $property->features()->attach($feature->id);

        $this->actingAs($customer)
            ->get(route('role.properties.show', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]))
            ->assertOk()
            ->assertSee('Assigned Agents')
            ->assertSee('cpd-agent-profile', false)
            ->assertSee('AR')
            ->assertSee('Property Consultant')
            ->assertSee('Eligible Detail Residence')
            ->assertSee('A calm residence with a private garden.')
            ->assertSee('Private Garden')
            ->assertSee('data-modal-open="property-details-modal"', false)
            ->assertSee('<dialog id="property-details-modal"', false)
            ->assertSee('Garden Villa')
            ->assertSee($property->property_code)
            ->assertSee('Property Information')
            ->assertSee('Detailed Specifications')
            ->assertSee('Total Floor Area')
            ->assertSee('2,200 sq ft')
            ->assertSee('Lot / Land Size')
            ->assertSee('0.25')
            ->assertSee('hectare')
            ->assertSee('Assigned Residence Agent')
            ->assertSee('+95 9 123 45* ***')
            ->assertDontSee('+95 9 123 456 789', false)
            ->assertSee('assigned.agent@example.test')
            ->assertSee('<div class="cpd-assigned-agent-list"', false)
            ->assertSee('data-modal-open="property-inquiry-modal"', false)
            ->assertSee('data-modal-open="property-viewing-modal"', false)
            ->assertSee('id="property-inquiry-modal"', false)
            ->assertSee('id="property-viewing-modal"', false)
            ->assertDontSee('At a glance')
            ->assertSee('Available')
            ->assertDontSee('<section class="cpd-listing-agent-card"', false)
            ->assertDontSee('Confidential Owner Name')
            ->assertDontSee('Confidential Creator Name')
            ->assertDontSee('confidential.creator@example.test');
    }

    public function test_assigned_agent_phone_is_masked_on_property_detail(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $agent = $this->createUserWithRole('Agent');
        $property = $this->createProperty(['title' => 'Masked Agent Residence']);
        $agent->forceFill(['phone' => '09668718335'])->save();

        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $agent->id,
            'assigned_by' => User::factory()->create()->id,
            'assigned_at' => now(),
        ]);

        $this->actingAs($customer)
            ->get(route('role.properties.show', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]))
            ->assertOk()
            ->assertSee('0966871****')
            ->assertSee('href="tel:09668718335"', false);
    }

    public function test_customer_detail_displays_structured_address_when_address_line_is_empty(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $property = $this->createProperty(['title' => 'Ngal House']);
        $property->address()->update([
            'address_line' => null,
            'house_number' => '12',
            'street_name' => 'Bahan Road',
            'building_name' => 'Ngal House',
            'unit' => '5A',
            'block' => '2',
        ]);

        $this->actingAs($customer)
            ->get(route('role.properties.show', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]))
            ->assertOk()
            ->assertSee('12 Bahan Road, Ngal House, Unit 5A, Block 2')
            ->assertDontSee('Location on request');

        $this->actingAs($customer)
            ->get(route('role.properties.index', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee($property->address->ward->township->name)
            ->assertDontSee('Location on request');
    }

    public function test_property_modals_show_the_property_and_configured_logo(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $property = $this->createProperty(['title' => 'Inquiry Residence']);
        $address = $this->createAddress();
        AgencySetting::create([
            'id' => 1,
            'agency_name' => 'Configured Realty',
            'profile_image_path' => 'agency/configured-logo.webp',
            'address_id' => $address->id,
        ]);

        $this->actingAs($customer)
            ->get(route('role.properties.show', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]))
            ->assertOk()
            ->assertSee('<dialog id="property-inquiry-modal" class="cpd-modal cpd-inquiry-modal"', false)
            ->assertSee('<p class="cpd-inquiry-property-label">Property of interest</p>', false)
            ->assertSee('<p class="cpd-inquiry-property-title">Inquiry Residence</p>', false)
            ->assertSee(
                '<img src="'.route('agency.profile-image').'" alt="" class="h-7 w-7 rounded object-contain" aria-hidden="true">',
                false
            )
            ->assertSee('<dialog id="property-viewing-modal" class="cpd-modal cpd-viewing-modal"', false)
            ->assertSee('<option value="At agency office" selected>At agency office</option>', false)
            ->assertSee('Request Viewing', false);
    }

    public function test_customer_can_submit_an_inquiry_for_the_property_in_the_route(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $otherCustomer = $this->createUserWithRole(CustomerRole::NAME);
        $property = $this->createProperty(
            ['title' => 'Inquiry Residence'],
            [
                ['purpose' => 'sale', 'price' => 80000000],
                ['purpose' => 'rent', 'price' => 30000000],
            ]
        );
        $otherProperty = $this->createProperty(['title' => 'Unselected Residence']);
        $detailUrl = route('role.properties.show', [
            'roleSlug' => 'customer',
            'property' => $property->id,
        ]);
        $selectedListing = $property->listings()->where('purpose', 'sale')->firstOrFail();
        $cheapestListingId = $property->listings()->orderBy('price')->value('id');
        $this->assertNotSame((int) $cheapestListingId, (int) $selectedListing->id);

        $inquiryPage = $this->actingAs($customer)
            ->get($detailUrl)
            ->assertOk()
            ->assertSee('name="property_listing_id"', false)
            ->assertSee('value="'.$selectedListing->id.'"', false)
            ->assertSee('Sale', false)
            ->assertSee('80,000,000', false)
            ->assertSee('name="subject"', false)
            ->assertSee('name="message"', false)
            ->assertSee('name="_token"', false)
            ->assertDontSee('name="customer_id"', false)
            ->assertSee(route('role.properties.inquiries.store', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]), false);

        preg_match(
            '/<select\b[^>]*id="inquiry-property-listing"[^>]*>(.*?)<\/select>/s',
            $inquiryPage->getContent(),
            $listingSelect
        );
        $this->assertArrayHasKey(1, $listingSelect);
        $this->assertSame(
            0,
            preg_match('/value="'.$selectedListing->id.'"\s+selected/', $listingSelect[1])
        );

        $this->actingAs($customer)
            ->from($detailUrl)
            ->followingRedirects()
            ->post(route('role.properties.inquiries.store', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]), [
                'property_listing_id' => $selectedListing->id,
                'subject' => 'Viewing information',
                'message' => 'Please share more details about this residence.',
                'recaptcha_token' => 'valid-captcha-token',
                'customer_id' => $otherCustomer->id,
                'property_id' => $otherProperty->id,
            ])
            ->assertOk()
            ->assertSee('Your inquiry has been submitted.');

        $this->assertDatabaseHas('inquiries', [
            'property_listing_id' => $selectedListing->id,
            'customer_id' => $customer->id,
            'subject' => 'Viewing information',
            'status' => 'new',
        ]);

        $inquiry = Inquiry::query()
            ->where('customer_id', $customer->id)
            ->where('property_listing_id', $selectedListing->id)
            ->firstOrFail();

        $this->assertDatabaseHas('inquiry_messages', [
            'inquiry_id' => $inquiry->id,
            'sender_id' => $customer->id,
            'message' => 'Please share more details about this residence.',
        ]);
    }

    public function test_customer_inquiry_preselects_the_only_available_listing(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $property = $this->createProperty(
            ['title' => 'Single Listing Residence'],
            [['purpose' => 'rent', 'price' => 30000000]]
        );
        $listing = $property->listings()->firstOrFail();

        $inquiryPage = $this->actingAs($customer)
            ->get(route('role.properties.show', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]))
            ->assertOk();

        preg_match(
            '/<select\b[^>]*id="inquiry-property-listing"[^>]*>(.*?)<\/select>/s',
            $inquiryPage->getContent(),
            $listingSelect
        );
        $this->assertArrayHasKey(1, $listingSelect);
        $this->assertSame(
            1,
            preg_match('/value="'.$listing->id.'"\s+selected/', $listingSelect[1])
        );
        $this->assertStringNotContainsString('Select Sale or Rental', $listingSelect[1]);
    }

    public function test_customer_inquiry_is_not_created_when_captcha_is_missing_or_invalid(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $property = $this->createProperty();
        $listing = $property->listings()->firstOrFail();
        $url = route('role.properties.inquiries.store', [
            'roleSlug' => 'customer',
            'property' => $property->id,
        ]);

        $this->actingAs($customer)
            ->post($url, [
                'property_listing_id' => $listing->id,
                'message' => 'Missing captcha.',
            ])
            ->assertSessionHasErrors('recaptcha_token');

        $this->actingAs($customer)
            ->post($url, [
                'property_listing_id' => $listing->id,
                'message' => 'Invalid captcha.',
                'recaptcha_token' => 'invalid-captcha-token',
            ])
            ->assertSessionHasErrors('recaptcha_token');

        $this->assertDatabaseCount('inquiries', 0);
    }

    public function test_customer_must_select_an_available_listing_for_the_inquiry(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $property = $this->createProperty();

        $this->actingAs($customer)
            ->post(route('role.properties.inquiries.store', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]), [
                'message' => 'Please contact me about this property.',
                'recaptcha_token' => 'valid-captcha-token',
            ])
            ->assertSessionHasErrors('property_listing_id');

        $this->assertDatabaseCount('inquiries', 0);
    }

    public function test_customer_cannot_submit_a_listing_from_another_property(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $property = $this->createProperty();
        $otherProperty = $this->createProperty();

        $this->actingAs($customer)
            ->post(route('role.properties.inquiries.store', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]), [
                'property_listing_id' => $otherProperty->listings()->value('id'),
                'message' => 'Please contact me about this property.',
                'recaptcha_token' => 'valid-captcha-token',
            ])
            ->assertSessionHasErrors('property_listing_id');

        $this->assertDatabaseCount('inquiries', 0);
    }

    public function test_repository_rejects_a_listing_that_does_not_belong_to_the_property(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $property = $this->createProperty();
        $otherProperty = $this->createProperty();

        try {
            app(InquiryRepository::class)->createForCustomer(
                (int) $property->id,
                (int) $otherProperty->listings()->value('id'),
                (int) $customer->id,
                null,
                'Please contact me about this property.'
            );

            $this->fail('A listing from another property must not create an inquiry.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('property_listing_id', $exception->errors());
        }

        $this->assertDatabaseCount('inquiries', 0);
    }

    public function test_repository_rejects_a_listing_that_is_no_longer_available(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $property = $this->createProperty();
        $listing = $property->listings()->firstOrFail();
        $listing->update(['listing_status' => 'reserved']);

        try {
            app(InquiryRepository::class)->createForCustomer(
                (int) $property->id,
                (int) $listing->id,
                (int) $customer->id,
                null,
                'Please contact me about this property.'
            );

            $this->fail('A listing that is no longer available must not create an inquiry.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('property_listing_id', $exception->errors());
        }

        $this->assertDatabaseCount('inquiries', 0);
    }

    public function test_customer_cannot_submit_an_unavailable_listing_for_an_eligible_property(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $property = $this->createProperty([], [
            ['purpose' => 'sale', 'listing_status' => 'available'],
            ['purpose' => 'rent', 'listing_status' => 'reserved'],
        ]);
        $availableListingId = $property->listings()
            ->where('listing_status', 'available')
            ->value('id');
        $unavailableListingId = $property->listings()
            ->where('listing_status', 'reserved')
            ->value('id');

        $this->actingAs($customer)
            ->get(route('role.properties.show', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]))
            ->assertOk()
            ->assertSee('value="'.$availableListingId.'"', false)
            ->assertDontSee('value="'.$unavailableListingId.'"', false);

        $this->actingAs($customer)
            ->post(route('role.properties.inquiries.store', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]), [
                'property_listing_id' => $unavailableListingId,
                'message' => 'Please contact me about this property.',
                'recaptcha_token' => 'valid-captcha-token',
            ])
            ->assertSessionHasErrors('property_listing_id');

        $this->assertDatabaseCount('inquiries', 0);
    }

    public function test_customer_cannot_choose_an_agent_for_an_inquiry(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $agent = $this->createUserWithRole('Agent');
        $property = $this->createProperty();

        $this->actingAs($customer)
            ->post(route('role.properties.inquiries.store', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]), [
                'property_listing_id' => $property->listings()->value('id'),
                'agent_id' => $agent->id,
                'message' => 'Please contact me about this property.',
                'recaptcha_token' => 'valid-captcha-token',
            ])
            ->assertSessionHasErrors('agent_id');

        $this->assertDatabaseCount('inquiries', 0);
    }

    public function test_customer_inquiry_submission_validates_subject_and_message(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $property = $this->createProperty();
        $listingId = $property->listings()->value('id');
        $url = route('role.properties.inquiries.store', [
            'roleSlug' => 'customer',
            'property' => $property->id,
        ]);

        $this->actingAs($customer)
            ->from(route('role.properties.show', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]))
            ->followingRedirects()
            ->post($url, [
                'property_listing_id' => $listingId,
                'subject' => '',
                'message' => '',
                'recaptcha_token' => 'valid-captcha-token',
            ])
            ->assertOk()
            ->assertSee('The message field is required.');

        $this->actingAs($customer)
            ->from(route('role.properties.show', [
                'roleSlug' => 'customer',
                'property' => $property->id,
            ]))
            ->post($url, [
                'property_listing_id' => $listingId,
                'subject' => str_repeat('s', 256),
                'message' => str_repeat('m', 5001),
                'recaptcha_token' => 'valid-captcha-token',
            ])
            ->assertSessionHasErrors(['subject', 'message']);

        $this->assertDatabaseCount('inquiries', 0);
    }

    public function test_only_customers_can_submit_inquiries_for_available_properties(): void
    {
        $property = $this->createProperty();
        $customerUrl = route('role.properties.inquiries.store', [
            'roleSlug' => 'customer',
            'property' => $property->id,
        ]);

        $this->post($customerUrl, [
            'message' => 'Please contact me.',
            'recaptcha_token' => 'valid-captcha-token',
        ])
            ->assertRedirect(route('login'));

        $admin = $this->createUserWithRole('Admin');
        $this->actingAsWithFreshSession($admin)
            ->post(route('role.properties.inquiries.store', [
                'roleSlug' => 'admin',
                'property' => $property->id,
            ]), [
                'message' => 'Please contact me.',
                'recaptcha_token' => 'valid-captcha-token',
            ])
            ->assertForbidden();

        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $unavailable = $this->createProperty([], [
            ['purpose' => 'sale', 'listing_status' => 'reserved'],
        ]);
        $this->actingAsWithFreshSession($customer)
            ->post(route('role.properties.inquiries.store', [
                'roleSlug' => 'customer',
                'property' => $unavailable->id,
            ]), [
                'property_listing_id' => $unavailable->listings()->value('id'),
                'message' => 'Please contact me.',
                'recaptcha_token' => 'valid-captcha-token',
            ])
            ->assertSessionHasErrors('property_listing_id');

        $this->assertDatabaseCount('inquiries', 0);
    }

    public function test_ineligible_property_details_return_not_found(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);

        $pending = $this->createProperty([
            'title' => 'Pending Detail Residence',
            'approval_status' => 'pending',
            'reviewed_at' => null,
        ]);

        $rejected = $this->createProperty([
            'title' => 'Rejected Detail Residence',
            'approval_status' => 'rejected',
            'rejection_reason' => 'Incomplete documentation.',
        ]);

        $reserved = $this->createProperty(['title' => 'Reserved Detail Residence'], [
            ['purpose' => 'sale', 'listing_status' => 'reserved'],
        ]);

        $sold = $this->createProperty(['title' => 'Sold Detail Residence'], [
            ['purpose' => 'sale', 'listing_status' => 'sold'],
        ]);

        $rented = $this->createProperty(['title' => 'Rented Detail Residence'], [
            ['purpose' => 'rent', 'listing_status' => 'rented'],
        ]);

        foreach ([$pending, $rejected, $reserved, $sold, $rented] as $ineligible) {
            $this->actingAs($customer)
                ->get(route('role.properties.show', [
                    'roleSlug' => 'customer',
                    'property' => $ineligible->id,
                ]))
                ->assertNotFound();
        }

        $this->actingAs($customer)
            ->get(route('role.properties.show', [
                'roleSlug' => 'customer',
                'property' => 999999,
            ]))
            ->assertNotFound();
    }

    public function test_customer_cannot_access_property_management_routes(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $property = $this->createProperty(['title' => 'Management Protected Residence']);

        $this->actingAs($customer)
            ->get(route('properties.index'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('properties.show', ['id' => $property->id]))
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('role.property-management', ['roleSlug' => 'customer']))
            ->assertForbidden();
    }

    public function test_agent_and_customer_user_is_denied_internal_property_data_while_customer_role_is_active(): void
    {
        $agentRole = Role::query()->firstOrCreate([
            'name' => 'Agent',
            'guard_name' => 'web',
        ]);
        $customerRole = Role::query()->firstOrCreate([
            'name' => CustomerRole::NAME,
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->assignRole([$agentRole, $customerRole]);
        $property = $this->createProperty(['created_by' => $user->id]);
        PropertyAssignment::create([
            'property_id' => $property->id,
            'agent_id' => $user->id,
            'assigned_by' => $user->id,
            'assigned_at' => now(),
        ]);
        $customerSession = ['active_role_id' => $customerRole->id];

        $this->actingAs($user)
            ->withSession($customerSession)
            ->get(route('role.property-management', ['roleSlug' => 'customer']))
            ->assertForbidden();

        $this->actingAs($user)
            ->withSession($customerSession)
            ->get(route('properties.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->withSession($customerSession)
            ->get(route('properties.show', ['id' => $property->id]))
            ->assertForbidden();

        $this->actingAs($user)
            ->withSession($customerSession)
            ->get(route('role.properties.index', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee($property->title);
    }

    public function test_admin_and_agent_property_management_remains_available(): void
    {
        $admin = $this->createUserWithRole('Admin');
        $agent = $this->createUserWithRole('Agent');

        $this->actingAsWithFreshSession($admin)
            ->get(route('role.property-management', ['roleSlug' => 'admin']))
            ->assertOk();

        $this->actingAsWithFreshSession($agent)
            ->get(route('role.property-management', ['roleSlug' => 'agent']))
            ->assertOk();
    }

    public function test_customer_dashboard_and_profile_remain_functional_with_the_new_catalog_link(): void
    {
        $customer = $this->createUserWithRole(CustomerRole::NAME);
        $this->createProperty(['title' => 'Dashboard Catalog Residence']);

        $this->actingAs($customer)
            ->get(route('role.dashboard', ['roleSlug' => 'customer']))
            ->assertOk()
            ->assertSee('Dashboard Catalog Residence')
            ->assertSee('Explore properties')
            ->assertSee(route('role.properties.index', ['roleSlug' => 'customer']), false);

        $this->actingAs($customer)
            ->get(route('role.profile', ['roleSlug' => 'customer']))
            ->assertOk();

        $this->actingAs($customer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee(route('role.properties.index', ['roleSlug' => 'customer']), false);
    }

    /**
     * Authenticate a different user without leaking the previous user's
     * active-role session into the next request.
     */
    private function actingAsWithFreshSession(User $user): self
    {
        $this->flushSession();

        return $this->actingAs($user);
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

    /**
     * @param array<string, mixed> $overrides
     * @param array<int, array<string, mixed>> $listings
     */
    private function createProperty(array $overrides = [], array $listings = [
        ['purpose' => 'sale', 'listing_status' => 'available'],
    ]): Property
    {
        $suffix = Str::lower(Str::random(8));

        $category = PropertyCategory::create([
            'name' => 'Residence '.$suffix,
            'slug' => 'residence-'.$suffix,
            'is_active' => true,
        ]);

        $owner = PropertyOwner::create([
            'name' => 'Owner '.$suffix,
        ]);

        $property = Property::create(array_merge([
            'category_id' => $category->id,
            'owner_id' => $owner->id,
            'created_by' => User::factory()->create()->id,
            'property_code' => 'PROP-'.Str::upper($suffix),
            'title' => 'Residence '.$suffix,
            'slug' => 'residence-'.$suffix,
            'description' => 'A residence in the ESTATE LUXE collection.',
            'bedrooms' => 3,
            'bathrooms' => 2.5,
            'garage_spaces' => 1,
            'address_id' => $this->createAddress()->id,
            'approval_status' => 'approved',
            'reviewed_at' => now(),
        ], $overrides));

        foreach ($listings as $listing) {
            PropertyListing::create(array_merge([
                'property_id' => $property->id,
                'price' => 250000,
                'currency' => 'MMK',
                'listing_status' => 'available',
            ], $listing));
        }

        return $property;
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function attachImage(Property $property, string $path, array $overrides = []): Media
    {
        Storage::disk('private')->put($path, 'image-bytes');

        return $property->media()->create(array_merge([
            'disk' => 'private',
            'file_path' => $path,
            'original_name' => basename($path),
            'mime_type' => 'image/jpeg',
            'file_size' => 11,
            'is_primary' => false,
            'sort_order' => 0,
        ], $overrides));
    }

    private function propertyImageUrl(Property $property, Media $media): string
    {
        return route('role.properties.images.show', [
            'roleSlug' => 'customer',
            'property' => $property->id,
            'media' => $media->id,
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
            'address_line' => 'No. 12, Golden Avenue, '.Str::headline($suffix),
        ]);
    }
}
