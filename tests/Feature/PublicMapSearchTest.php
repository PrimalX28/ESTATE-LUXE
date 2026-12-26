<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Property;
use App\Models\PropertyListing;
use App\Services\PropertyService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class PublicMapSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_map_search_page_is_available(): void
    {
        config(['services.arcgis.api_key' => 'test-map-key']);

        $response = $this->get('/properties/map');

        $response->assertOk();
        $response->assertViewIs('public.properties.map');
        $response->assertSee('Map Search');
        $response->assertDontSee('User management and role-based access control.', false);
        $response->assertSee('property-map', false);
        $response->assertSee('name="purpose"', false);
        $response->assertSee('value="sale">For sale</option>', false);
        $response->assertSee('value="rent">For rent</option>', false);
        $response->assertSee('data-map-style="standard"', false);
        $response->assertSee('data-map-style="hybrid"', false);
        $response->assertSee('data-map-style="satellite"', false);
        $response->assertSee('esri-leaflet-vector@5.0.0', false);
        $response->assertSee("vectorBasemapLayer('arcgis/imagery/standard'", false);
        $response->assertSee("vectorBasemapLayer('arcgis/imagery'", false);
        $response->assertSee("'https://tile.openstreetmap.org/{z}/{x}/{y}.png'", false);
        $response->assertSee('.tile.openstreetmap.org/', false);
        $response->assertDontSee('basemaps.cartocdn.com', false);
        $response->assertSee('const standardGroup = L.layerGroup', false);
        $response->assertSee('map.removeLayer(activeBaseGroup)', false);
        $response->assertSee('activeBaseGroup = nextGroup', false);
        $response->assertSee("layer.on('tileerror'", false);
        $response->assertDontSee('World_Boundaries_and_Places', false);
        $response->assertSee('id="map-price-legend"', false);
        $response->assertSee('price-cluster-icon', false);
        $response->assertSee("low: '#48a868'", false);
        $response->assertSee("middle: '#ff914d'", false);
        $response->assertSee("high: '#e23b32'", false);
        $response->assertSee('form.addEventListener(\'submit\'', false);
        $response->assertSee('form.addEventListener(\'reset\'', false);
        $response->assertSee('loadMapProperties();', false);
        $response->assertDontSee('will be connected in the next phase');
        $response->assertSee('id="search-map-area"', false);
        $response->assertSee("map.on('moveend zoomend'", false);
        $response->assertSee("loadMapProperties({ withinBounds: true })", false);
        $response->assertSee("query.set(entry[0], String(entry[1]))", false);
    }

    public function test_map_styles_remain_available_without_arcgis_key_and_explain_optional_configuration(): void
    {
        config(['services.arcgis.api_key' => null]);

        $response = $this->get('/properties/map');

        $response->assertOk();
        $response->assertSee('data-map-style="standard"', false);
        $response->assertSee('data-map-style="hybrid"', false);
        $response->assertSee('data-map-style="satellite"', false);
        $response->assertSee('ARCGIS_API_KEY', false);
        $response->assertDontSee('esri-leaflet-vector@5.0.0', false);
    }

    public function test_map_property_data_returns_coordinate_marker_data(): void
    {
        $property = new Property([
            'title' => 'Coordinate Test Property',
        ]);
        $property->setAttribute('id', 123);

        $address = new Address([
            'address_line' => 'Test Address',
            'latitude' => '16.8409000',
            'longitude' => '96.1735000',
        ]);

        $listing = new PropertyListing([
            'purpose' => 'sale',
            'price' => '250000',
            'currency' => 'MMK',
            'listing_status' => 'available',
        ]);

        $property->setRelation('address', $address);
        $property->setRelation('listings', new Collection([$listing]));
        $property->setRelation('media', new Collection());

        $propertyService = Mockery::mock(PropertyService::class);
        $propertyService->shouldReceive('getMapProperties')
            ->once()
            ->andReturn(new Collection([$property]));
        $this->app->instance(PropertyService::class, $propertyService);

        $response = $this->getJson('/properties/map/data');

        $response->assertOk();
        $response->assertJsonCount(1);
        $response->assertJsonPath('0.id', 123);
        $response->assertJsonPath('0.latitude', 16.8409);
        $response->assertJsonPath('0.longitude', 96.1735);
        $response->assertJsonPath('0.title', 'Coordinate Test Property');
        $response->assertJsonPath('0.detail_url', route('role.properties.show', [
            'roleSlug' => 'customer',
            'property' => 123,
        ]));
    }
}
